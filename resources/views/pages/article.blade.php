<x-layout :title="$article->title" :description="$article->excerpt ?: $article->title" :image="$article->image_path && $article->visibility === 'public' ? route('article.image', $article) : null">
    <article class="wrap narrow page">
        @unless ($article->published_at)<p class="notice">Dette er et utkast. Bare redaktører ser det.</p>@endunless
        <h1>{{ $article->title }}</h1>
        <p class="meta">{{ $article->published_at?->translatedFormat('j. F Y') }}@if ($article->visibility === 'members') · For medlemmer @endif</p>
        @if ($article->excerpt)<p class="lead">{{ $article->excerpt }}</p>@endif
        @if ($article->image_path)<img class="cover" src="{{ route('article.image', $article) }}" alt="">@endif
        <div class="prose" dir="auto">{{ $article->bodyHtml() }}</div>
        <p><a href="{{ route('articles') }}">Alle artikler</a></p>
    </article>
</x-layout>
