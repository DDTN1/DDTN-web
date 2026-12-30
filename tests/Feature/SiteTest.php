<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\User;
use App\Support\NationalId;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
        $form = ['name' => 'Ny', 'email' => 'Ny@Example.test', 'password' => 'hemmelig1234', 'password_confirmation' => 'hemmelig1234', 'consent' => '1', 'national_id' => self::fnr(1), 'address' => 'Storgata 1', 'postal_code' => '0155', 'city' => 'Oslo', 'role' => 'admin', 'status' => 'active'];
        $first = $this->post('/bli-medlem', $form)->assertRedirect('/logg-inn');
        $user = User::firstWhere('email', 'ny@example.test');
        $this->assertSame(['member', 'pending', 'private'], [$user->role, $user->status, $user->visibility]);

        // Samme svar når adressen finnes fra før.
        $this->assertSame($first->headers->get('Location'), $this->post('/bli-medlem', $form)->assertSessionHasNoErrors()->headers->get('Location'));
        $this->assertSame(1, User::count());

        $login = ['login' => 'ny@example.test', 'password' => 'hemmelig1234'];
        $this->post('/logg-inn', $login)->assertSessionHasErrors('login');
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
        $this->actingAs($user)->put('/min-side/profil', ['name' => 'Nytt Navn', 'national_id' => self::fnr(1), 'address' => 'Storgata 1', 'postal_code' => '0155', 'city' => 'Oslo', 'email' => $user->email, 'visibility' => 'members', 'role' => 'admin', 'image' => UploadedFile::fake()->image('p.jpg', 900, 900)])->assertSessionHasNoErrors();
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

    /** Lager syntetiske numre (måned + 80), som aldri tilhører en virkelig person. */
    private static function fnr(int $n, string $date = '158190'): string
    {
        for ($serial = 100, $found = 0; $serial < 500; $serial++) {
            for ($c = 0; $c < 100; $c++) {
                $id = $date.$serial.sprintf('%02d', $c);
                if (NationalId::isValid($id) && ++$found === $n) {
                    return $id;
                }
            }
        }
        throw new \RuntimeException('Fant ikke testnummer');
    }

    private function identified(int $n, array $a = []): User
    {
        $user = $this->user($a);
        $user->setNationalId(self::fnr($n))->save();

        return $user;
    }

    public function test_national_id_validation(): void
    {
        $id = self::fnr(1);
        $this->assertSame('1990-01-15', NationalId::birthDate($id)->toDateString());
        $this->assertFalse(NationalId::isValid(substr($id, 0, 10).(((int) $id[10] + 1) % 10)));
        $this->assertFalse(NationalId::isValid('00000000000'));
        $this->assertFalse(NationalId::isValid('123'));
        $this->app['env'] = 'production';
        $this->assertFalse(NationalId::isValid($id));
        $this->app['env'] = 'testing';
    }

    public function test_register_without_email_and_phone_and_store_encrypted(): void
    {
        $form = ['name' => 'Uten Epost', 'national_id' => self::fnr(1), 'address' => 'Hemmelig gate 5', 'postal_code' => '0155', 'city' => 'Oslo', 'password' => 'hemmelig1234', 'password_confirmation' => 'hemmelig1234', 'consent' => '1'];
        foreach (['national_id', 'address', 'postal_code', 'city'] as $field) {
            $this->post('/bli-medlem', [$field => ''] + $form)->assertSessionHasErrors($field);
        }
        $this->post('/bli-medlem', ['national_id' => '12345678901'] + $form)->assertSessionHasErrors('national_id')->assertSessionMissing('_old_input.national_id');
        $this->travel(11)->minutes();
        $this->post('/bli-medlem', $form)->assertSessionHasNoErrors();
        $this->post('/bli-medlem', $form)->assertSessionHasNoErrors();
        $this->assertSame(1, User::count());
        $row = json_encode(DB::table('users')->first());
        $this->assertStringNotContainsString(self::fnr(1), $row);
        $this->assertStringNotContainsString('Hemmelig gate', $row);

        $user = User::sole();
        Mail::shouldReceive('raw')->never();
        $this->actingAs($this->user(['role' => 'admin']))->put("/admin/medlemmer/$user->id", ['role' => 'member', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->get("/admin/medlemmer/$user->id")->assertSee('Hemmelig gate')->assertDontSee(self::fnr(1));
    }

    public function test_login_with_national_id_email_or_phone(): void
    {
        $user = $this->identified(1, ['email' => 'a@example.test', 'phone' => '912 34 567']);
        $id = self::fnr(1);
        foreach ([$id, substr($id, 0, 6).' '.substr($id, 6), 'A@example.test', '91234567', '+47 912 34 567', '004791234567'] as $login) {
            $this->post('/logg-inn', ['login' => $login, 'password' => 'password'])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post('/logg-ut');
        }
        $this->post('/logg-inn', ['login' => $id, 'password' => 'feil'])->assertSessionHasErrors('login');
        $this->post('/logg-inn', ['login' => $id])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_shared_phone_finds_the_right_person(): void
    {
        $a = $this->identified(1, ['phone' => '91234567', 'password' => 'passord-a-1']);
        $b = $this->identified(2, ['phone' => '91234567', 'password' => 'passord-b-2']);
        $this->post('/logg-inn', ['login' => '91234567', 'password' => 'passord-b-2']);
        $this->assertAuthenticatedAs($b);
        $this->post('/logg-ut');
        $a->update(['password' => 'passord-b-2']);
        $this->post('/logg-inn', ['login' => '91234567', 'password' => 'passord-b-2'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->identified(1);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/logg-inn', ['login' => self::fnr(1), 'password' => 'feil']);
        }
        $this->post('/logg-inn', ['login' => self::fnr(1), 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_private_details_are_never_shown_to_members_and_reveal_is_logged(): void
    {
        $user = $this->identified(1, ['visibility' => 'public', 'address' => 'Hemmelig gate 5', 'email' => 'skjult@example.test']);
        $this->get("/medlemmer/$user->id")->assertOk()->assertDontSee(self::fnr(1))->assertDontSee('Hemmelig gate')->assertDontSee('skjult@example.test')->assertDontSee(substr(self::fnr(1), 0, 6));
        $this->actingAs($this->user(['role' => 'editor']));
        $this->get("/admin/medlemmer/$user->id")->assertForbidden();
        $this->post("/admin/medlemmer/$user->id/fodselsnummer")->assertForbidden();
        $this->post("/admin/medlemmer/$user->id/passordlenke")->assertForbidden();
        $this->actingAs($this->user(['role' => 'admin']))->post("/admin/medlemmer/$user->id/fodselsnummer")->assertSee(self::fnr(1));
        $this->assertStringContainsString("#$user->id", AuditLog::sole()->action);
        $this->assertStringNotContainsString(self::fnr(1), AuditLog::sole()->action);
    }

    public function test_changing_email_needs_password_and_national_id_is_locked(): void
    {
        $user = $this->identified(1, ['email' => 'gammel@example.test']);
        $form = ['name' => 'N', 'address' => 'Storgata 1', 'postal_code' => '0155', 'city' => 'Oslo', 'visibility' => 'private', 'email' => 'ny@example.test', 'national_id' => self::fnr(2)];
        $this->actingAs($user)->put('/min-side/profil', $form)->assertSessionHasErrors('profile_password');
        $this->assertSame('gammel@example.test', $user->fresh()->email);
        $this->put('/min-side/profil', $form + ['profile_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(['ny@example.test', self::fnr(1)], [$user->fresh()->email, $user->fresh()->national_id]);
        $this->put('/min-side/profil', ['email' => '', 'profile_password' => 'password'] + $form)->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->email);
    }

    public function test_admin_password_link_works_once(): void
    {
        $user = $this->identified(1, ['email' => null]);
        $this->actingAs($this->user(['role' => 'admin']));
        $link = $this->post("/admin/medlemmer/$user->id/passordlenke")->assertOk()->viewData('link');
        $this->post('/logg-ut');
        $this->get("/passordlenke/$user->id")->assertForbidden();
        $this->get($link)->assertOk();
        $new = ['password' => 'nyttpassord99', 'password_confirmation' => 'nyttpassord99'];
        $this->post($link, $new)->assertRedirect('/logg-inn');
        $this->post($link, $new)->assertForbidden();
        $this->post('/logg-inn', ['login' => self::fnr(1), 'password' => 'nyttpassord99'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_unapproved_member_sees_only_public_content_until_admin_approves(): void
    {
        $this->article(['slug' => 'apen', 'title' => 'Apen artikkel']);
        $this->article(['slug' => 'intern', 'title' => 'Intern artikkel', 'visibility' => 'members']);
        $event = $this->event(['visibility' => 'members', 'title' => 'Internt arrangement']);
        $album = Album::create(['title' => 'Internt album', 'visibility' => 'members']);
        $profile = $this->user(['visibility' => 'members']);
        $applicant = $this->identified(1, ['status' => 'pending', 'visibility' => 'public']);
        $internal = ['/artikler/intern', "/arrangementer/$event->id", "/galleri/$album->id", "/medlemmer/$profile->id"];
        $login = ['login' => self::fnr(1), 'password' => 'password'];

        $this->post('/logg-inn', $login)->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->get('/artikler')->assertSee('Apen artikkel')->assertDontSee('Intern artikkel');
        foreach ($internal as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/medlemmer')->assertRedirect('/logg-inn');
        $this->get("/medlemmer/$applicant->id")->assertNotFound();

        // En redaktør kan ikke godkjenne, bare en administrator.
        $approve = ['role' => 'member', 'status' => 'active'];
        $this->actingAs($this->user(['role' => 'editor']))->put("/admin/medlemmer/$applicant->id", $approve)->assertForbidden();
        $this->assertSame('pending', $applicant->fresh()->status);
        $this->actingAs($this->user(['role' => 'admin']))->put("/admin/medlemmer/$applicant->id", $approve);
        $this->post('/logg-ut');

        $this->post('/logg-inn', $login)->assertSessionHasNoErrors();
        foreach ($internal as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_article_search_respects_visibility(): void
    {
        $this->article(['slug' => 'a', 'title' => 'Stjernen forklart', 'body' => 'Fem farger, 100% ekte']);
        $this->article(['slug' => 'b', 'title' => 'Pilegrimsferden', 'body' => 'April']);
        $this->article(['slug' => 'c', 'title' => 'Intern om stjernen', 'visibility' => 'members']);
        $this->article(['slug' => 'd', 'title' => 'Utkast om stjernen', 'published_at' => null]);
        $this->get('/artikler?sok=STJERNEN+farger')->assertSee('Stjernen forklart')->assertDontSee('Pilegrimsferden');
        $this->get('/artikler?sok=stjernen')->assertSee('1 treff')->assertDontSee('Intern om')->assertDontSee('Utkast om');
        $this->get('/artikler?sok=%25')->assertSee('1 treff');
        $this->get('/artikler?sok[]=x')->assertOk();
        $this->actingAs($this->user())->get('/artikler?sok=stjernen')->assertSee('2 treff');
    }

    public function test_prepared_articles_are_imported_once_as_drafts(): void
    {
        $this->artisan('ddtn:articles')->assertSuccessful();
        $this->assertSame(4, Article::whereNull('published_at')->count());
        Article::firstWhere('slug', 'hvem-er-druserne')->update(['title' => 'Endret']);
        $this->artisan('ddtn:articles');
        $this->assertSame([4, 'Endret'], [Article::count(), Article::firstWhere('slug', 'hvem-er-druserne')->title]);
        $this->get('/artikler/hvem-er-druserne')->assertNotFound();
        $this->actingAs($this->user(['role' => 'editor']))->get('/artikler/hvem-er-druserne')->assertOk()->assertSee('Det begynte i Kairo');
    }

    public function test_faith_page_is_editable_and_links_only_to_published_articles(): void
    {
        $this->artisan('ddtn:articles');
        $this->get('/drusisk-tro')->assertOk()->assertSee('Gud er én')->assertSee('nabi-shuayb.jpg')->assertDontSee('Les artikkelen');
        Article::firstWhere('slug', 'den-drusiske-stjernen')->forceFill(['published_at' => now()->subHour()])->save();
        $this->get('/drusisk-tro')->assertSee('/artikler/den-drusiske-stjernen')->assertDontSee('/artikler/hvem-er-druserne');
        $this->actingAs($this->user(['role' => 'admin']))->put('/admin/sider/drusisk-tro', ['body' => "Innledning\r\n\r\n## Ny del\r\n\r\nNy <b>tekst</b>\r\n\r\n## Fellesskapet\r\n\r\nMer"])->assertSessionHasNoErrors();
        $this->get('/drusisk-tro')->assertOk()->assertSee('<h2>Ny del</h2>', false)->assertSee('fellesskap.jpg')->assertDontSee('Gud er én')->assertDontSee('<b>', false);
    }
}
