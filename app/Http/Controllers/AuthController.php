<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\NationalId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public static function passwordRules(): array
    {
        return ['required', 'string', 'max:72', 'confirmed', PasswordRule::min(10)->letters()->numbers()];
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $identifier = str_contains($data['login'], '@') ? mb_strtolower(trim($data['login'])) : NationalId::normalize($data['login']);
        // Nøkkelen lagres i databasen, så den må ikke kunne regnes tilbake til et fødselsnummer.
        $account = 'login:'.hash_hmac('sha256', $identifier, config('app.key'));
        $limits = [$account.'|'.$request->ip() => 5, $account => 30];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
            }
        }

        $candidates = User::findForLogin($data['login']);
        if ($candidates->isEmpty()) {
            Hash::make($data['password']); // Lik svartid enten kontoen finnes eller ikke.
        }
        $matches = $candidates->filter(fn (User $user) => Hash::check($data['password'], $user->password));

        if ($matches->isEmpty()) {
            RateLimiter::hit($account.'|'.$request->ip());
            RateLimiter::hit($account, 900);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['login' => 'Flere kontoer bruker dette telefonnummeret. Logg inn med fødselsnummer.']);
        }
        RateLimiter::clear($account.'|'.$request->ip());

        // Status vises først når passordet er riktig, så ingen kan sjekke hvem som er medlem.
        $user = $matches->first();
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['login' => $user->status === 'pending'
                ? 'Kontoen din venter på godkjenning fra en administrator.'
                : 'Kontoen er sperret. Ta kontakt med oss.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('account'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /** Regler for fødselsnummer. Verdien må være renset med NationalId::normalize først. */
    public static function nationalIdRules(): array
    {
        return ['required', 'string', function ($attribute, $value, $fail) {
            if (! NationalId::isValid($value)) {
                $fail('Fødselsnummeret er ikke gyldig. Sjekk at alle 11 sifrene er riktige.');
            }
        }];
    }

    public static function addressRules(): array
    {
        return [
            'address' => ['required', 'string', 'max:200'],
            'postal_code' => ['required', 'string', 'regex:/^\d{4}$/'],
            'city' => ['required', 'string', 'max:80'],
        ];
    }

    public function register(Request $request)
    {
        $request->merge(['national_id' => NationalId::normalize($request->string('national_id'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'national_id' => self::nationalIdRules(),
            ...self::addressRules(),
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+()-]{8,}$/'],
            'password' => self::passwordRules(),
            'consent' => ['accepted'],
        ]);
        $email = isset($data['email']) ? mb_strtolower($data['email']) : null;

        // Samme svar enten personen finnes eller ikke: medlemskap i et trossamfunn er sensitivt.
        $existing = User::where('national_id_hash', NationalId::hash($data['national_id']))
            ->when($email, fn ($q) => $q->orWhere('email', $email))->first();
        if ($existing) {
            Hash::make($data['password']);
            if ($existing->email) {
                $this->mail($existing->email, 'Du har allerede en konto hos DDTN', "Hei!\n\nNoen prøvde å registrere en konto med opplysningene dine, men du har allerede en. Har du glemt passordet, kan du velge et nytt her:\n".route('password.request')."\n\nHilsen DDTN");
            }
        } else {
            $user = new User(['email' => $email] + collect($data)->only(['name', 'password', 'phone', 'address', 'postal_code', 'city'])->all());
            $user->setNationalId($data['national_id'])->forceFill(['consented_at' => now()])->save();
            if ($email) {
                $this->mail($email, 'Vi har mottatt registreringen din', "Hei!\n\nTakk for registreringen. En administrator ser på den, og du får en ny e-post når kontoen er godkjent.\n\nHilsen DDTN");
            }
        }

        return redirect()->route('login')->with('status', 'Takk! Vi har mottatt registreringen. Du kan logge inn når en administrator har godkjent den. Hører du ikke fra oss, ta kontakt.');
    }

    /** Engangslenke som en administrator har laget for et medlem uten e-post. */
    public function showLinkReset(Request $request, User $user)
    {
        $this->checkLink($request, $user);

        return view('auth.link-reset', ['action' => $request->fullUrl()]);
    }

    public function linkReset(Request $request, User $user)
    {
        $this->checkLink($request, $user);
        $data = $request->validate(['password' => self::passwordRules()]);
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        AccountController::endSessions($user);

        return redirect()->route('login')->with('status', __('passwords.reset'));
    }

    public static function passwordLink(User $user): string
    {
        return URL::temporarySignedRoute('password.link', now()->addDay(), ['user' => $user->id, 'v' => self::linkVersion($user)]);
    }

    /** Endres når passordet endres, så lenken virker bare én gang. */
    private static function linkVersion(User $user): string
    {
        return hash_hmac('sha256', 'link:'.$user->password, config('app.key'));
    }

    private function checkLink(Request $request, User $user): void
    {
        abort_unless($request->hasValidSignature() && hash_equals(self::linkVersion($user), (string) $request->query('v')), 403, 'Lenken er brukt eller utløpt.');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            Password::sendResetLink(['email' => mb_strtolower($request->string('email'))]);
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('status', __('passwords.sent'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string'], 'email' => ['required', 'email'], 'password' => self::passwordRules()]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            AccountController::endSessions($user);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    private function mail(string $to, string $subject, string $text): void
    {
        try {
            Mail::raw($text, fn ($mail) => $mail->to($to)->subject($subject));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
