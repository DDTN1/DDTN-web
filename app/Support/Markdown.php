<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Markdown
{
    /** Markdown til HTML. Rå HTML og usikre lenker fjernes. */
    public static function html(string $text): HtmlString
    {
        return new HtmlString(Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]));
    }
}
