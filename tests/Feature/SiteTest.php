<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContactMessage;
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
        $public = ['/', '/om-oss', '/drusisk-tro', '/personvern', '/artikler', '/artikler/velkommen-til-den-nye-nettsiden', '/arrangementer', '/timeplan', '/kontakt'];
        foreach ([...$public, '/logg-inn', '/bli-medlem', '/glemt-passord', '/nytt-passord/abc'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/tro.html')->assertRedirect('/drusisk-tro');
        $this->actingAs(User::firstWhere('email', 'admin@example.test'));
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.test', 'message' => 'Hei']);
        foreach ([...$public, '/medlemmer', '/min-side', '/min-side/profil', '/min-side/mine-data', '/admin', '/admin/artikler', '/admin/artikler/create', '/admin/artikler/1/edit', '/admin/arrangementer', '/admin/arrangementer/create', '/admin/arrangementer/1/edit', '/admin/timeplan', '/admin/timeplan/create', '/admin/timeplan/1/edit', '/admin/medlemmer?sok=test', '/admin/meldinger'] as $url) {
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
}
