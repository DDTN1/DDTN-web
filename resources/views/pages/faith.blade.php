<x-layout title="Drusisk tro" description="Kort om drusisk tro, historie, hellige steder og hvor drusere bor.">
    <div class="wrap page">
        <h1>Drusisk tro</h1>
        <div class="lead faith-intro">{{ $intro }}</div>
        @foreach ($sections as $section)
            <section class="topic {{ $section['image'] ? 'split' : 'narrow-topic' }}">
                @if ($section['image'])<img src="{{ asset('images/'.$section['image'][0]) }}" alt="{{ $section['image'][1] }}" loading="lazy">@endif
                <div class="prose" dir="auto"><h2>{{ $section['title'] }}</h2>{{ $section['html'] }}
                    @if ($section['article'])<p><a href="{{ route('article', $section['article']) }}">Les artikkelen: {{ $section['article']->title }}</a></p>@endif</div>
            </section>
        @endforeach
        <p class="actions"><a class="btn" href="{{ route('articles') }}">Alle artikler</a>@if (auth()->user()?->isAdmin()) <a class="btn quiet" href="{{ route('admin.pages.edit', 'drusisk-tro') }}">Rediger siden</a>@endif</p>
    </div>
</x-layout>
