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

    /** Alle ordene må finnes i tittel, ingress eller tekst. */
    public function scopeSearch(Builder $query, string $search): void
    {
        foreach (array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 8) as $word) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($word)).'%';
            $query->where(function (Builder $q) use ($like) {
                foreach (['title', 'excerpt', 'body'] as $column) {
                    $q->orWhereRaw("LOWER($column) LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }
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
