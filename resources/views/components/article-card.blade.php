@props(['article'])
<article class="story">
    @if ($article->image_path)<img src="{{ route('article.image', $article) }}" alt="" loading="lazy">@endif
    <p class="meta">{{ $article->published_at?->translatedFormat('j. F Y') }}@if ($article->visibility === 'members') · For medlemmer @endif</p>
    <h3><a href="{{ route('article', $article) }}">{{ $article->title }}</a></h3>
    @if ($article->excerpt)<p>{{ $article->excerpt }}</p>@endif
</article>
