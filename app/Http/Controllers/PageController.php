<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\User;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PageController extends Controller
{
    public function home(Request $request)
    {
        return view('pages.home', [
            'articles' => Article::published()->visibleTo($request->user())->latest('published_at')->take(3)->get(),
            'events' => Event::upcoming()->visibleTo($request->user())->take(3)->get(),
        ]);
    }

    public function articles(Request $request)
    {
        return view('pages.articles', [
            'articles' => Article::published()->visibleTo($request->user())->latest('published_at')->paginate(9),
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
