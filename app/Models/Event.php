<?php

namespace App\Models;

use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'description', 'place', 'starts_at', 'ends_at', 'visibility', 'signup', 'capacity'])]
class Event extends Model
{
    use HasVisibility;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'signup' => 'boolean', 'capacity' => 'integer'];
    }

    public function signups(): HasMany
    {
        return $this->hasMany(EventSignup::class);
    }

    /** Antall personer som kommer, gjester medregnet. */
    public function attending(): int
    {
        return $this->signups()->count() + (int) $this->signups()->sum('guests');
    }

    public function signupOpen(): bool
    {
        return $this->signup && $this->starts_at->isFuture();
    }

    /** Kommende arrangementer, også de som pågår nå. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }
}
