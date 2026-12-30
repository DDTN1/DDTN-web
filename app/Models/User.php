<?php

namespace App\Models;

use App\Notifications\ResetPasswordNb;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// role og status er med vilje ikke "fillable": de endres bare av en administrator.
#[Fillable(['name', 'email', 'password', 'phone', 'city', 'bio', 'visibility'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['member' => 'Medlem', 'editor' => 'Redaktør', 'admin' => 'Administrator'];

    public const STATUSES = ['pending' => 'Venter på godkjenning', 'active' => 'Aktiv', 'blocked' => 'Sperret'];

    public const VISIBILITIES = [
        'private' => 'Bare meg og administrator',
        'members' => 'Innloggede medlemmer',
        'public' => 'Alle på internett',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'consented_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEditor(): bool
    {
        return in_array($this->role, ['editor', 'admin'], true);
    }

    public function isLastAdmin(): bool
    {
        return $this->isAdmin()
            && self::where('role', 'admin')->where('status', 'active')->whereKeyNot($this->id)->doesntExist();
    }

    public function profileVisibleTo(?User $viewer): bool
    {
        if ($viewer && ($viewer->is($this) || $viewer->isAdmin())) {
            return true;
        }

        return $this->isActive()
            && ($this->visibility === 'public' || ($this->visibility === 'members' && $viewer !== null));
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNb($token));
    }
}
