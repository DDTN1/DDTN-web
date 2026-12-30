<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Page;
use App\Models\Photo;
use App\Models\User;
use App\Support\ImageStore;
use App\Support\Markdown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PageController extends Controller
{
    public function home(Request $request)
    {
        return view('pages.home', [
            'articles' => Article::published()->visibleTo($request->user())->latest('published_at')->take(3)->get(),
            'events' => Event::upcoming()->visibleTo($request->user())->take(4)->get(),
            'photos' => Photo::whereHas('album', fn ($q) => $q->visibleTo($request->user()))->latest('id')->take(4)->get(),
        ]);
    }

    public function page(string $slug)
    {
        return view('pages.page', ['page' => Page::current($slug)]);
    }

    /** Hver mellomtittel (##) blir en del av siden. Bilde og artikkel velges ut fra tittelen. */
    public function faith(Request $request)
    {
        $extras = [
            'Gud er én' => [['nabi-ayoub.jpg', 'Helligdommen Nabi Ayoub'], 'hvem-er-druserne'],
            'Stjernen og de fem fargene' => [['flagg.png', 'Det drusiske flagget'], 'den-drusiske-stjernen'],
            'Fellesskapet' => [['fellesskap.jpg', 'Drusiske menn med tradisjonelle hodeplagg'], null],
            'Hellige steder' => [['nabi-shuayb.jpg', 'Helligdommen Nabi Shuayb'], 'ziyarat-al-nabi-shuayb'],
            'Hvor drusere bor' => [['suwayda.jpg', 'Suwayda i Syria'], null],
            'Historien' => [null, 'sultan-pasha-al-atrash'],
        ];
        $parts = preg_split('/^##[ \t]+(.+?)[ \t]*\R/mu', Page::current('drusisk-tro')->body."\n", -1, PREG_SPLIT_DELIM_CAPTURE);
        $articles = Article::published()->visibleTo($request->user())
            ->whereIn('slug', array_filter(array_column($extras, 1)))->get()->keyBy('slug');

        return view('pages.faith', [
            'intro' => Markdown::html($parts[0]),
            'sections' => collect(array_chunk(array_slice($parts, 1), 2))->map(fn ($part) => [
                'title' => $part[0],
                'html' => Markdown::html($part[1]),
                'image' => $extras[$part[0]][0] ?? null,
                'article' => $articles->get($extras[$part[0]][1] ?? ''),
            ]),
        ]);
    }

    public function sitemap()
    {
        $urls = collect(['home', 'about', 'statutes', 'faith', 'articles', 'events', 'gallery', 'schedule', 'contact', 'privacy'])
            ->map(fn ($name) => route($name))
            ->concat(Article::published()->visibleTo(null)->pluck('slug')->map(fn ($slug) => route('article', $slug)))
            ->concat(Event::upcoming()->visibleTo(null)->pluck('id')->map(fn ($id) => route('event', $id)));
        $xml = $urls->map(fn ($url) => '<url><loc>'.e($url).'</loc></url>')->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$xml.'</urlset>')
            ->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        // En testadresse skal ikke dukke opp i Google.
        $text = config('ddtn.noindex')
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /admin\nDisallow: /min-side\nDisallow: /medlemmer\nSitemap: ".route('sitemap')."\n";

        return response($text)->header('Content-Type', 'text/plain');
    }

    public function articles(Request $request)
    {
        $search = is_string($request->query('sok')) ? mb_substr(trim($request->query('sok')), 0, 100) : '';

        return view('pages.articles', [
            'search' => $search,
            'articles' => Article::published()->visibleTo($request->user())
                ->when($search !== '', fn ($q) => $q->search($search))
                ->latest('published_at')->paginate(9)->withQueryString(),
        ]);
    }

    public function article(Request $request, Article $article)
    {
        abort_unless($article->visibleTo($request->user()), 404);

        return view('pages.article', ['article' => $article->load('author')]);
    }

    public function articleImage(Request $request, Article $article)
    {
        abort_unless($article->visibleTo($request->user()), 404);

        return ImageStore::response($article->image_path);
    }

    public function events(Request $request)
    {
        return view('pages.events', [
            'upcoming' => Event::upcoming()->visibleTo($request->user())->get(),
            'past' => Event::visibleTo($request->user())->where('starts_at', '<', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))
                ->latest('starts_at')->take(6)->get(),
        ]);
    }

    public function schedule()
    {
        return view('pages.schedule', ['activities' => Activity::orderBy('weekday')->orderBy('starts')->get()]);
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function sendContact(Request $request)
    {
        // Skjult felt som bare roboter fyller ut.
        if ($request->filled('website')) {
            return back()->with('status', 'Takk! Meldingen er sendt.');
        }

        $message = ContactMessage::create($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]));

        try {
            Mail::raw("Fra: {$message->name} <{$message->email}>\n\n{$message->message}", fn ($mail) => $mail
                ->to(config('ddtn.contact_email'))->replyTo($message->email)->subject('Ny melding fra ddtn.no'));
        } catch (Throwable $e) {
            report($e); // Meldingen er uansett lagret og vises under Admin → Meldinger.
        }

        return back()->with('status', 'Takk! Meldingen er sendt.');
    }

    public function members()
    {
        return view('pages.members', [
            'members' => User::where('status', 'active')->whereIn('visibility', ['members', 'public'])->orderBy('name')->paginate(24),
        ]);
    }

    public function member(Request $request, User $user)
    {
        abort_unless($user->profileVisibleTo($request->user()), 404);

        return view('pages.member', ['member' => $user]);
    }

    public function memberPhoto(Request $request, User $user)
    {
        abort_unless($user->profileVisibleTo($request->user()), 404);

        return ImageStore::response($user->photo_path);
    }
}
