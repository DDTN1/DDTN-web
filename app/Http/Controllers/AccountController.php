<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Event;
use App\Models\EventSignup;
use App\Models\User;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('account.show', [
            'user' => $request->user(),
            'events' => Event::upcoming()->take(4)->get(),
            'signups' => EventSignup::with('event')->where('user_id', $request->user()->id)->whereHas('event', fn ($q) => $q->where('starts_at', '>=', now()))->get()->sortBy('event.starts_at'),
            'articles' => Article::published()->latest('published_at')->take(4)->get(),
        ]);
    }

    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in(array_keys(User::VISIBILITIES))],
            'image' => ImageStore::RULES,
        ]);
        $user = $request->user();
        $old = $user->photo_path;
        unset($data['image']);
        $user->fill($data);

        if ($request->hasFile('image')) {
            $user->photo_path = ImageStore::save($request->file('image'), 'members', 800);
        } elseif ($request->boolean('remove_image')) {
            $user->photo_path = null;
        }
        $user->save();
        if ($old !== $user->photo_path) {
            ImageStore::delete($old);
        }

        return redirect()->route('account')->with('status', 'Profilen er lagret.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => AuthController::passwordRules()]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        self::endSessions($user, $request->session()->getId());

        return redirect()->route('account')->with('status', 'Passordet er endret. Du er logget ut på andre enheter.');
    }

    public function export(Request $request)
    {
        return response()->json($request->user()->only([
            'name', 'email', 'phone', 'city', 'bio', 'visibility', 'role', 'status', 'consented_at', 'approved_at', 'created_at',
        ]) + ['signups' => EventSignup::with('event')->where('user_id', $request->user()->id)->get()
            ->map(fn ($s) => ['event' => $s->event->title, 'starts_at' => $s->event->starts_at, 'guests' => $s->guests])], 200, ['Content-Disposition' => 'attachment; filename="mine-data-ddtn.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();
        if ($user->isLastAdmin()) {
            return back()->withErrors(['current_password' => 'Du er den eneste administratoren. Gi rollen til en annen først.']);
        }

        Auth::logout();
        self::deleteUser($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kontoen og opplysningene dine er slettet.');
    }

    public static function deleteUser(User $user): void
    {
        self::endSessions($user);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        ImageStore::delete($user->photo_path);
        $user->delete();
    }

    public static function endSessions(User $user, ?string $except = null): void
    {
        DB::table('sessions')->where('user_id', $user->id)->when($except, fn ($q) => $q->where('id', '!=', $except))->delete();
    }
}
