<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Event;
use App\Models\User;
use App\Support\NationalId;
use Illuminate\Database\Seeder;

/** Eksempeldata for lokal testing. Kjøres aldri i produksjon. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Eksempeldata kan bare legges inn lokalt.');

            return;
        }

        $admin = User::factory()->create(['name' => 'Test Admin', 'email' => 'admin@example.test', 'role' => 'admin']);
        User::factory()->create(['name' => 'Test Redaktør', 'email' => 'redaktor@example.test', 'role' => 'editor']);
        User::factory()->create(['name' => 'Test Medlem', 'email' => 'medlem@example.test', 'visibility' => 'members', 'city' => 'Oslo', 'bio' => 'Dette er en eksempelprofil.']);
        User::factory()->create(['name' => 'Ny Søker', 'email' => 'ny@example.test', 'status' => 'pending']);

        // Syntetiske fødselsnumre (måned + 80). De tilhører ingen virkelige personer.
        foreach (User::all() as $user) {
            $user->setNationalId(self::syntheticId($user->id))->fill(['address' => 'Eksempelveien '.$user->id, 'postal_code' => '0155', 'city' => 'Oslo'])->save();
        }

        foreach ([['Velkommen til den nye nettsiden', 'public'], ['Eksempel på en artikkel', 'public'], ['Bare for medlemmer', 'members']] as $i => [$title, $visibility]) {
            $article = new Article(['title' => $title, 'excerpt' => 'Eksempeltekst som viser hvordan en artikkel ser ut.', 'body' => "Dette er en **eksempelartikkel**.\n\n## En mellomtittel\n\nRedaktører og administratorer kan skrive, lagre utkast og publisere.\n\n- Første punkt\n- Andre punkt", 'visibility' => $visibility]);
            $article->forceFill(['slug' => Article::uniqueSlug($title), 'user_id' => $admin->id, 'published_at' => now()->subDays($i)])->save();
        }

        Event::create(['title' => 'Kulturkveld', 'description' => 'En kveld med fellesskap, samtaler og kultur.', 'place' => 'Oslo', 'starts_at' => now()->addDays(12)->setTime(18, 0), 'visibility' => 'public', 'signup' => true, 'capacity' => 40]);
        Event::create(['title' => 'Familiesamling', 'description' => 'Sosial samling for familier og barn.', 'place' => 'Oslo', 'starts_at' => now()->addDays(25)->setTime(14, 0), 'visibility' => 'public']);

        foreach ([[1, '18:00', '20:00', 'Undervisning'], [3, '18:00', '19:30', 'Ungdomsaktivitet'], [5, '19:00', '20:30', 'Samling'], [7, '14:00', '16:00', 'Kultur og familie']] as [$day, $from, $to, $title]) {
            Activity::create(['weekday' => $day, 'starts' => $from, 'ends' => $to, 'title' => $title, 'place' => 'Oslo']);
        }
    }

    public static function syntheticId(int $n): string
    {
        for ($i = 0; ; $i++) {
            $id = '158190'.sprintf('%05d', 10000 + $i);
            if (NationalId::isValid($id) && --$n < 1) {
                return $id;
            }
        }
    }
}
