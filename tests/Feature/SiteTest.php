<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $a = []): User
    {
        return User::factory()->create($a);
    }

    private function article(array $a = []): Article
    {
        $article = new Article;
        $article->forceFill($a + ['title' => 'T', 'slug' => 't', 'body' => 'Tekst', 'visibility' => 'public', 'published_at' => now()->subHour()])->save();

        return $article;
    }

    public function test_all_pages_render_for_each_role(): void
    {
        $this->seed(DatabaseSeeder::class);
        $public = ['/', '/om-oss', '/drusisk-tro', '/personvern', '/artikler', '/artikler/velkommen-til-den-nye-nettsiden', '/arrangementer', '/timeplan', '/kontakt', '/vedtekter', '/galleri', '/arrangementer/1', '/arrangementer/1/kalender.ics', '/sitemap.xml', '/robots.txt'];
        foreach ([...$public, '/logg-inn', '/bli-medlem', '/glemt-passord', '/nytt-passord/abc'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/tro.html')->assertRedirect('/drusisk-tro');
        $this->actingAs(User::firstWhere('email', 'admin@example.test'));
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.test', 'message' => 'Hei']);
        foreach ([...$public, '/medlemmer', '/min-side', '/min-side/profil', '/min-side/mine-data', '/admin', '/admin/artikler', '/admin/artikler/create', '/admin/artikler/1/edit', '/admin/arrangementer', '/admin/arrangementer/create', '/admin/arrangementer/1/edit', '/admin/timeplan', '/admin/timeplan/create', '/admin/timeplan/1/edit', '/admin/medlemmer?sok=test', '/admin/meldinger', '/admin/galleri', '/admin/galleri/create', '/admin/sider', '/admin/sider/vedtekter', '/admin/logg', '/admin/arrangementer/1/deltakere'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_registration_needs_approval_and_cannot_set_role(): void
    {
        $form = ['name' => 'Ny', 'email' => 'Ny@Example.test', 'password' => 'hemmelig1234', 'password_confirmation' => 'hemmelig1234', 'consent' => '1', 'role' => 'admin', 'status' => 'active'];
        $first = $this->post('/bli-medlem', $form)->assertRedirect('/logg-inn');
        $user = User::firstWhere('email', 'ny@example.test');
        $this->assertSame(['member', 'pending', 'private'], [$user->role, $user->status, $user->visibility]);

        // Samme svar når adressen finnes fra før.
        $this->assertSame($first->headers->get('Location'), $this->post('/bli-medlem', $form)->assertSessionHasNoErrors()->headers->get('Location'));
        $this->assertSame(1, User::count());

        $login = ['email' => 'ny@example.test', 'password' => 'hemmelig1234'];
        $this->post('/logg-inn', $login)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->user(['role' => 'admin']))->put("/admin/medlemmer/$user->id", ['role' => 'editor', 'status' => 'active']);
        $this->post('/logg-ut');
        $this->post('/logg-inn', $login)->assertRedirect('/min-side');
        $this->assertAuthenticatedAs($user->fresh());
        $this->get('/admin')->assertOk();
        $this->get('/admin/medlemmer')->assertForbidden();
    }

    public function test_only_the_right_roles_reach_admin(): void
    {
        $target = $this->user();
        $this->get('/admin')->assertRedirect('/logg-inn');
        $this->actingAs($this->user())->get('/admin')->assertForbidden();
        $this->post('/admin/artikler', [])->assertForbidden();
        $this->actingAs($this->user(['role' => 'editor']));
        $this->put("/admin/medlemmer/$target->id", ['role' => 'admin', 'status' => 'active'])->assertForbidden();
        $this->delete("/admin/medlemmer/$target->id")->assertForbidden();
        $this->get('/admin/meldinger')->assertForbidden();
        $this->assertSame('member', $target->fresh()->role);
    }

    public function test_profile_visibility(): void
    {
        $viewer = $this->user();
        foreach (['private' => [404, 404], 'members' => [404, 200], 'public' => [200, 200]] as $visibility => [$guest, $member]) {
            $u = $this->user(['visibility' => $visibility, 'phone' => '12345678', 'name' => "Person $visibility"]);
            $this->app['auth']->forgetGuards();
            $this->get("/medlemmer/$u->id")->assertStatus($guest)->assertDontSee('12345678');
            $this->actingAs($viewer)->get("/medlemmer/$u->id")->assertStatus($member)->assertDontSee('12345678');
        }
        $this->get('/medlemmer')->assertSee('Person public')->assertSee('Person members')->assertDontSee('Person private');
        $blocked = $this->user(['visibility' => 'public', 'status' => 'blocked']);
        $this->get("/medlemmer/$blocked->id")->assertNotFound();
    }

    public function test_articles_drafts_and_member_content(): void
    {
        $this->article(['slug' => 'utkast', 'title' => 'Utkastet', 'published_at' => null]);
        $this->article(['slug' => 'intern', 'title' => 'Internt', 'visibility' => 'members']);
        $this->get('/artikler')->assertDontSee('Utkastet')->assertDontSee('Internt');
        $this->get('/artikler/utkast')->assertNotFound();
        $this->get('/artikler/intern')->assertNotFound();
        $this->actingAs($this->user());
        $this->get('/artikler/intern')->assertOk();
        $this->get('/artikler/utkast')->assertNotFound();
        $this->actingAs($this->user(['role' => 'editor']))->get('/artikler/utkast')->assertOk();
    }

    public function test_editor_can_publish_with_image_and_html_is_stripped(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(['role' => 'editor']));
        $this->post('/admin/artikler', ['title' => 'Å være', 'body' => "<script>alert(1)</script>\n\n**Fet** [x](javascript:alert(1))", 'visibility' => 'public', 'action' => 'publish', 'image' => UploadedFile::fake()->image('a.png', 2000, 1000)])->assertSessionHasNoErrors();
        $article = Article::sole();
        Storage::disk('local')->assertExists($article->image_path);
        $this->get(route('article', $article))->assertOk()->assertSee('<strong>Fet</strong>', false)->assertDontSee('<script>alert', false)->assertDontSee('javascript:alert', false);
        $this->get(route('article.image', $article))->assertOk();
        $path = $article->image_path;
        $this->delete("/admin/artikler/$article->id");
        Storage::disk('local')->assertMissing($path);
    }

    public function test_blocked_user_is_logged_out_and_last_admin_is_protected(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/min-side')->assertOk();
        $user->forceFill(['status' => 'blocked'])->save();
        $this->get('/min-side')->assertRedirect('/logg-inn');
        $this->assertGuest();

        $admin = $this->user(['role' => 'admin']);
        $this->actingAs($admin)->delete('/min-side', ['current_password' => 'password'])->assertSessionHasErrors('current_password');
        $this->put("/admin/medlemmer/$admin->id", ['role' => 'member', 'status' => 'active'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_member_can_edit_export_and_delete_own_account(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $this->actingAs($user)->put('/min-side/profil', ['name' => 'Nytt Navn', 'visibility' => 'members', 'role' => 'admin', 'image' => UploadedFile::fake()->image('p.jpg', 900, 900)])->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame(['Nytt Navn', 'members', 'member'], [$user->name, $user->visibility, $user->role]);
        $this->get('/min-side/mine-data')->assertJsonMissingPath('password')->assertJsonPath('name', 'Nytt Navn');
        $this->delete('/min-side', ['current_password' => 'feil'])->assertSessionHasErrors();
        $this->delete('/min-side', ['current_password' => 'password'])->assertRedirect('/');
        $this->assertNull(User::find($user->id));
        Storage::disk('local')->assertMissing($user->photo_path);
    }

    public function test_contact_form_stores_message_and_ignores_bots(): void
    {
        $form = ['name' => 'Ola', 'email' => 'ola@example.test', 'message' => 'Hei'];
        $this->post('/kontakt', $form + ['website' => 'spam']);
        $this->assertSame(0, ContactMessage::count());
        $this->post('/kontakt', $form)->assertSessionHas('status');
        $this->assertSame(1, ContactMessage::count());
        $this->post('/kontakt', [])->assertSessionHasErrors(['name', 'email', 'message']);
    }

    private function event(array $a = []): Event
    {
        return Event::create($a + ['title' => 'Fest', 'place' => 'Oslo', 'starts_at' => now()->addWeek(), 'visibility' => 'public', 'signup' => true]);
    }

    public function test_event_signup_respects_capacity(): void
    {
        $event = $this->event(['capacity' => 3]);
        $url = "/arrangementer/$event->id/pamelding";
        $this->put($url, ['guests' => 0])->assertRedirect('/logg-inn');
        $first = $this->user();
        $this->actingAs($first)->put($url, ['guests' => 1])->assertSessionHasNoErrors();
        $this->put($url, ['guests' => 2])->assertSessionHasNoErrors();
        $this->assertSame(3, $event->attending());
        $this->actingAs($this->user())->put($url, ['guests' => 0])->assertSessionHasErrors('guests');
        $this->actingAs($first)->get('/min-side')->assertSee('Du er påmeldt');
        $this->get('/min-side/mine-data')->assertJsonPath('signups.0.guests', 2);
        $this->delete($url);
        $this->assertSame(0, $event->attending());
    }

    public function test_signup_closed_for_past_events_and_events_without_signup(): void
    {
        $this->actingAs($this->user());
        foreach ([['starts_at' => now()->subDay()], ['signup' => false]] as $attributes) {
            $event = $this->event($attributes);
            $this->put("/arrangementer/$event->id/pamelding", ['guests' => 0])->assertSessionHasErrors('guests');
        }
    }

    public function test_member_events_and_participant_list_are_hidden(): void
    {
        $event = $this->event(['visibility' => 'members', 'title' => 'Hemmelig møte']);
        $this->get("/arrangementer/$event->id")->assertNotFound();
        $this->get("/arrangementer/$event->id/kalender.ics")->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee("/arrangementer/$event->id");
        $this->actingAs($this->user())->get("/arrangementer/$event->id")->assertOk();
        $this->get("/admin/arrangementer/$event->id/deltakere")->assertForbidden();
    }

    public function test_gallery_upload_and_member_albums(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(['role' => 'editor']));
        $this->post('/admin/galleri', ['title' => 'Sommer', 'visibility' => 'members', 'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();
        $this->post('/admin/galleri', ['title' => 'Feil', 'visibility' => 'public', 'photos' => [UploadedFile::fake()->create('x.php', 5)]])->assertSessionHasErrors('photos.0');
        $album = Album::sole();
        $photo = $album->photos()->first();
        $this->get("/galleri/$album->id")->assertOk();
        $this->get("/galleri/bilde/$photo->id")->assertOk();
        $this->get("/admin/galleri/$album->id/edit")->assertOk();
        $this->post('/logg-ut');
        $this->get("/galleri/$album->id")->assertNotFound();
        $this->get("/galleri/bilde/$photo->id")->assertNotFound();
        $this->get('/galleri')->assertDontSee('Sommer');
        $this->actingAs($this->user(['role' => 'editor']))->delete("/admin/galleri/$album->id");
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_admin_can_edit_pages_and_changes_are_logged(): void
    {
        $this->get('/vedtekter')->assertSee('Formål');
        $this->actingAs($this->user(['role' => 'editor']))->put('/admin/sider/om-oss', ['body' => 'X'])->assertForbidden();
        $this->get('/admin/logg')->assertForbidden();
        $this->actingAs($this->user(['role' => 'admin']))->put('/admin/sider/om-oss', ['body' => '## Ny tekst'])->assertSessionHasNoErrors();
        $this->get('/om-oss')->assertSee('<h2>Ny tekst</h2>', false);
        $this->get('/admin/sider/finnes-ikke')->assertNotFound();
        $this->assertStringContainsString('Om oss', AuditLog::sole()->action);
    }
}
