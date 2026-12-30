<?php

namespace App\Models;

use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'place', 'starts_at', 'ends_at', 'visibility'])]
class Event extends Model
{
    use HasVisibility;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** Kommende arrangementer, også de som pågår nå. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }
}
