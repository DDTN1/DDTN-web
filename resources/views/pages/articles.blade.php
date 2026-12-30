<x-layout title="Artikler">
    <div class="wrap page"><h1>Artikler</h1>
        @if ($articles->isEmpty())<p class="empty">Ingen artikler er publisert ennå.</p>@endif
        <div class="stories">@foreach ($articles as $article)<x-article-card :article="$article" />@endforeach</div>
        {{ $articles->links() }}
    </div>
</x-layout>
