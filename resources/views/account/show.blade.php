<x-layout title="Min side"><div class="wrap page">
    <div class="person"><x-avatar :user="$user" :size="96" /><div><h1>Hei, {{ $user->name }}</h1>
        <p class="meta">{{ \App\Models\User::ROLES[$user->role] }} · Profilen vises for: {{ mb_strtolower(\App\Models\User::VISIBILITIES[$user->visibility]) }}</p></div></div>
    <p class="actions"><a class="btn" href="{{ route('account.edit') }}">Rediger profil</a> <a class="btn quiet" href="{{ route('member', $user) }}">Se profilen</a> <a class="btn quiet" href="{{ route('members') }}">Medlemmer</a></p>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Logg ut</button></form>
    @if ($signups->isNotEmpty())<section class="gap"><h2>Du er påmeldt</h2>
        <ul class="lines">@foreach ($signups as $s)<li><a href="{{ route('event', $s->event) }}">{{ $s->event->title }}</a><span class="meta">{{ $s->event->starts_at->translatedFormat('j. F') }} kl. {{ $s->event->starts_at->format('H:i') }}@if ($s->guests) · {{ $s->guests }} {{ $s->guests === 1 ? 'gjest' : 'gjester' }}@endif</span></li>@endforeach</ul></section>@endif
    <div class="split top gap">
        <section><h2>Kommende arrangementer</h2>@forelse ($events as $event)<x-event-row :event="$event" />@empty<p class="empty">Ingen kommende arrangementer.</p>@endforelse</section>
        <section><h2>Nytt for deg</h2>@forelse ($articles as $article)<x-article-card :article="$article" />@empty<p class="empty">Ingen artikler ennå.</p>@endforelse</section>
    </div></div></x-layout>
