<x-layout>
    <section class="hero">
        <div class="wrap">
            <h1>Druser i Norge</h1>
            <p>Det drusiske trossamfunn i Norge bygger fellesskap, bevarer kulturarv og skaper trygge møteplasser.</p>
            <p class="actions"><a class="btn light" href="{{ route('events') }}">Se arrangementer</a> <a class="btn ghost" href="{{ route('register') }}">Bli medlem</a></p>
        </div>
    </section>
    <section class="wrap section">
        <div class="head"><h2>Kommende arrangementer</h2><a href="{{ route('schedule') }}">Fast ukeplan</a></div>
        @forelse ($events as $event)<x-event-row :event="$event" />@empty<p class="empty">Ingen arrangementer er lagt inn ennå. Se <a href="{{ route('schedule') }}">timeplanen</a> for faste aktiviteter.</p>@endforelse
    </section>
    @if ($articles->isNotEmpty())
        <section class="wrap section">
            <div class="head"><h2>Siste artikler</h2><a href="{{ route('articles') }}">Alle artikler</a></div>
            <div class="stories">@foreach ($articles as $article)<x-article-card :article="$article" />@endforeach</div>
        </section>
    @endif
    <section class="quote"><div class="wrap">
        <blockquote><p>«Religionen tilhører Gud, og fedrelandet tilhører alle.»</p><footer>Sultan Pasha al-Atrash</footer></blockquote>
    </div></section>
    <section class="wrap section split">
        <img src="{{ asset('images/fellesskap.jpg') }}" alt="Drusisk fellesskap" loading="lazy">
        <div>
            <h2>Verdiene våre</h2>
            <dl class="values">
                <dt>Ærlighet og sannferdighet</dt><dd>Sannhet i ord og handling er grunnsteinen i vår etikk.</dd>
                <dt>Egeninnsats og ærlig arbeid</dt><dd>Å forsørge seg selv og bidra til samfunnet gir verdighet.</dd>
                <dt>Respekt for mangfold</dt><dd>Vi driver ikke misjonering, og søker fredelig sameksistens med alle.</dd>
            </dl>
            <p><a href="{{ route('faith') }}">Les om drusisk tro</a></p>
        </div>
    </section>
</x-layout>
