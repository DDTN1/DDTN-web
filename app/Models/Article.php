<?php

namespace App\Models;

use App\Models\Concerns\HasVisibility;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

#[Fillable(['title', 'excerpt', 'body', 'visibility'])]
class Article extends Model
{
    use HasVisibility;

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function visibleTo(?User $viewer): bool
    {
        if ($viewer?->isEditor()) {
            return true;
        }

        return $this->published_at?->isPast() && ($this->visibility === 'public' || $viewer !== null);
    }

    public function bodyHtml(): HtmlString
    {
        return Markdown::html($this->body);
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title, '-', 'no'), 200, '') ?: 'artikkel';
        $slug = $base;
        for ($i = 2; self::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
