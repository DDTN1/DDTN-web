<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasVisibility
{
    public function scopeVisibleTo(Builder $query, ?User $viewer): void
    {
        if (! $viewer) {
            $query->where('visibility', 'public');
        }
    }

    public function isVisibleTo(?User $viewer): bool
    {
        return $this->visibility === 'public' || $viewer !== null;
    }
}
