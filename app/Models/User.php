<?php

namespace App\Models;

use App\Notifications\ResetPasswordNb;
use App\Support\NationalId;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// role og status er med vilje ikke "fillable": de endres bare av en administrator.
#[Fillable(['name', 'email', 'password', 'phone', 'address', 'postal_code', 'city', 'bio', 'visibility'])]
#[Hidden(['password', 'remember_token', 'national_id', 'national_id_hash'])]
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
            'national_id' => 'encrypted',
            'address' => 'encrypted',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value));
    }

    public function setNationalId(string $id): static
    {
        return $this->forceFill(['national_id' => $id, 'national_id_hash' => NationalId::hash($id)]);
    }

    public function age(): ?int
    {
        return $this->national_id ? NationalId::birthDate($this->national_id)?->age : null;
    }

    /**
     * Kontoer som passer med fødselsnummer, e-post eller telefon.
     * Et telefonnummer kan deles av en familie, så det kan gi flere treff.
     */
    public static function findForLogin(string $login): Collection
    {
        $login = trim($login);
        if (str_contains($login, '@')) {
            return self::where('email', mb_strtolower($login))->get();
        }
        $id = NationalId::normalize($login);
        if (preg_match('/^\d{11}$/', $id)) {
            return self::where('national_id_hash', NationalId::hash($id))->get();
        }
        $phone = Phone::normalize($login);

        return $phone ? self::where('phone', $phone)->oldest('id')->limit(8)->get() : new Collection;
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
