<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('sok')->trim()->limit(100, '')->toString();
        $status = $request->query('status');

        return view('admin.users', [
            'users' => User::query()
                ->when(is_string($status) && isset(User::STATUSES[$status]), fn ($q) => $q->where('status', $status))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('name', "%$search%")->orWhereLike('email', "%$search%")))
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderBy('name')
                ->paginate(30)->withQueryString(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
        ]);
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'Du kan ikke endre din egen rolle eller status.']);
        }

        $approvedNow = $data['status'] === 'active' && ! $user->approved_at;
        $user->forceFill($data + ($approvedNow ? ['approved_at' => now()] : []))->save();
        // Bare kontonummeret logges, så navnet ikke blir liggende etter at en konto er slettet.
        AuditLog::record("Satte konto #{$user->id} til ".User::ROLES[$data['role']].', '.mb_strtolower(User::STATUSES[$data['status']]));
        if ($data['status'] !== 'active') {
            AccountController::endSessions($user);
        }

        if ($approvedNow && $user->email) {
            try {
                Mail::raw("Hei!\n\nKontoen din hos DDTN er godkjent. Du kan logge inn her:\n".route('login')."\n\nHilsen DDTN",
                    fn ($mail) => $mail->to($user->email)->subject('Kontoen din er godkjent'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', $user->name.' er oppdatert.');
    }

    public function show(User $user)
    {
        return view('admin.user', ['user' => $user]);
    }

    /** Viser hele fødselsnummeret én gang. Oppslaget logges. */
    public function reveal(User $user)
    {
        AuditLog::record("Viste fødselsnummeret til konto #{$user->id}");

        return response()->view('admin.user', ['user' => $user, 'revealed' => true])->header('Cache-Control', 'no-store');
    }

    public function passwordLink(User $user)
    {
        abort_unless($user->isActive(), 404);
        AuditLog::record("Laget passordlenke for konto #{$user->id}");

        return response()->view('admin.user', ['user' => $user, 'link' => AuthController::passwordLink($user)])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'Slett din egen konto fra Min side.']);
        }
        AuditLog::record("Slettet konto #{$user->id}");
        AccountController::deleteUser($user);

        return redirect()->route('admin.users')->with('status', 'Kontoen er slettet.');
    }
}
