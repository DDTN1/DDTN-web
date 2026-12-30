<?php

namespace App\Models;

use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['title', 'description', 'visibility'])]
class Album extends Model
{
    use HasVisibility;

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('id');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(Photo::class)->oldestOfMany();
    }
}
