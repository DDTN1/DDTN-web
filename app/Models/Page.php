<?php

namespace App\Models;

use App\Support\Markdown;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Faste sider. Standardteksten ligger i resources/content til en administrator endrer den. */
#[Fillable(['slug', 'body'])]
class Page extends Model
{
    public const TITLES = ['om-oss' => 'Om oss', 'drusisk-tro' => 'Drusisk tro', 'vedtekter' => 'Vedtekter', 'personvern' => 'Personvern'];

    public static function current(string $slug): self
    {
        abort_unless(isset(self::TITLES[$slug]), 404);

        return self::firstWhere('slug', $slug)
            ?? new self(['slug' => $slug, 'body' => file_get_contents(resource_path("content/$slug.md"))]);
    }

    public function title(): string
    {
        return self::TITLES[$this->slug];
    }

    public function bodyHtml(): HtmlString
    {
        return Markdown::html($this->body);
    }
}
