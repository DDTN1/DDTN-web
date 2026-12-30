<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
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
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = mb_strtolower($data['email']);
        $key = 'login:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        if (! Auth::validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        RateLimiter::clear($key);

        // Status vises først når passordet er riktig, så ingen kan sjekke hvem som er medlem.
        $user = User::where('email', $email)->firstOrFail();
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => $user->status === 'pending'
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

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'password' => self::passwordRules(),
            'consent' => ['accepted'],
        ]);
        $email = mb_strtolower($data['email']);

        // Samme svar enten adressen finnes eller ikke: medlemskap i et trossamfunn er sensitivt.
        if (User::where('email', $email)->exists()) {
            Hash::make($data['password']);
            $this->mail($email, 'Du har allerede en konto hos DDTN', "Hei!\n\nNoen prøvde å registrere en konto med denne adressen, men du har allerede en. Har du glemt passordet, kan du velge et nytt her:\n".route('password.request')."\n\nHilsen DDTN");
        } else {
            $user = new User(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
            $user->forceFill(['consented_at' => now()])->save();
            $this->mail($email, 'Vi har mottatt registreringen din', "Hei!\n\nTakk for registreringen. En administrator ser på den, og du får en ny e-post når kontoen er godkjent.\n\nHilsen DDTN");
        }

        return redirect()->route('login')->with('status', 'Takk! Vi har mottatt registreringen. Du får e-post når en administrator har godkjent den.');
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
