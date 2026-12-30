<x-layout title="Artikler">
    <div class="wrap page"><h1>Artikler</h1>
        <form class="filter" method="get" role="search"><input type="search" name="sok" value="{{ $search }}" maxlength="100" placeholder="Søk i artikler" aria-label="Søk i artikler"><button class="btn quiet">Søk</button></form>
        @if ($search !== '')<p class="meta">{{ $articles->total() }} treff på «{{ $search }}». <a href="{{ route('articles') }}">Vis alle</a></p>
        @elseif ($articles->isEmpty())<p class="empty">Ingen artikler er publisert ennå.</p>@endif
        <div class="stories">@foreach ($articles as $article)<x-article-card :article="$article" />@endforeach</div>
        {{ $articles->links() }}
    </div>
</x-layout>
