<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;

/** Legger artiklene i resources/content/articles inn som utkast. Rører aldri artikler som finnes. */
class ImportArticles extends Command
{
    protected $signature = 'ddtn:articles';

    protected $description = 'Legger inn ferdigskrevne artikler som utkast';

    public function handle(): int
    {
        foreach (glob(resource_path('content/articles/*.md')) as $file) {
            $slug = basename($file, '.md');
            if (Article::where('slug', $slug)->exists()) {
                $this->line("Finnes fra før: $slug");

                continue;
            }
            // Fila har tittel, ingress og tekst, skilt med en tom linje.
            [$title, $excerpt, $body] = explode("\n\n", trim(file_get_contents($file)), 3);
            $article = new Article(['title' => ltrim($title, '# '), 'excerpt' => $excerpt, 'body' => $body, 'visibility' => 'public']);
            $article->forceFill(['slug' => $slug])->save();
            $this->info("Lagt inn som utkast: $slug");
        }

        return self::SUCCESS;
    }
}
