@php($next = $events->first())
<x-layout>
    <section class="hero">
        <div class="wrap">
            <h1>Druser i Norge</h1>
            <p>Det drusiske trossamfunn i Norge bygger fellesskap, bevarer kulturarv og skaper trygge møteplasser.</p>
            <p class="actions"><a class="btn light" href="{{ route('register') }}">Bli medlem</a> <a class="btn ghost" href="{{ route('about') }}">Om oss</a></p>
        </div>
    </section>
    @if ($next)
        <div class="wrap"><a class="next" href="{{ route('event', $next) }}">
            <time datetime="{{ $next->starts_at->toIso8601String() }}"><strong>{{ $next->starts_at->format('j') }}</strong>{{ $next->starts_at->translatedFormat('F') }}</time>
            <span><small>Neste arrangement</small><b>{{ $next->title }}</b>{{ ucfirst($next->starts_at->translatedFormat('l')) }} kl. {{ $next->starts_at->format('H:i') }}, {{ $next->place }}</span>
            <span class="go">{{ $next->signupOpen() ? 'Meld deg på' : 'Se mer' }}</span></a></div>
    @endif
    <section class="wrap section split intro">
        <div><h2>Et fellesskap med lange røtter</h2>
            <p class="lead">Druserne har dype historiske og filosofiske røtter fra Midtøsten. Vi tar vare på arven, og vil være brobyggere i det norske samfunnet.</p>
            <p><a href="{{ route('faith') }}">Les om drusisk tro</a></p></div>
        <img src="{{ asset('images/fellesskap.jpg') }}" alt="Drusiske menn med tradisjonelle hodeplagg" loading="lazy">
    </section>
    <section class="tint"><div class="wrap section">
        <h2>Verdiene våre</h2>
        <dl class="values three">
            <div><dt>Ærlighet og sannferdighet</dt><dd>Sannhet i ord og handling er grunnsteinen i vår etikk.</dd></div>
            <div><dt>Egeninnsats og ærlig arbeid</dt><dd>Å forsørge seg selv og bidra til samfunnet gir verdighet.</dd></div>
            <div><dt>Respekt for mangfold</dt><dd>Vi driver ikke misjonering, og søker fredelig sameksistens med alle.</dd></div>
        </dl></div></section>
    @if ($articles->isNotEmpty())
        <section class="wrap section">
            <div class="head"><h2>Siste artikler</h2><a href="{{ route('articles') }}">Alle artikler</a></div>
            <div class="stories lead-first">@foreach ($articles as $article)<x-article-card :article="$article" />@endforeach</div>
        </section>
    @endif
    @if ($events->count() > 1)
        <section class="wrap section">
            <div class="head"><h2>Flere arrangementer</h2><a href="{{ route('events') }}">Alle arrangementer</a></div>
            @foreach ($events->skip(1) as $event)<x-event-row :event="$event" />@endforeach
        </section>
    @endif
    @if ($photos->isNotEmpty())
        <section class="wrap section">
            <div class="head"><h2>Fra galleriet</h2><a href="{{ route('gallery') }}">Se galleriet</a></div>
            <div class="photos">@foreach ($photos as $photo)<a href="{{ route('album', $photo->album_id) }}"><img src="{{ route('photo', $photo) }}" alt="Bilde fra galleriet" loading="lazy"></a>@endforeach</div>
        </section>
    @endif
    <section class="quote"><div class="wrap">
        <blockquote><p class="original" lang="ar" dir="rtl">الدين لله والوطن للجميع</p><p>«Religionen er for Gud, og fedrelandet er for alle.»</p><footer>Sultan Pasha al-Atrash</footer></blockquote>
    </div></section>
</x-layout>
