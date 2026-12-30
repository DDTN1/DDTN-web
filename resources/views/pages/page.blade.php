<x-layout :title="$page->title()"><div class="wrap narrow page"><h1>{{ $page->title() }}</h1>
    <div class="prose" dir="auto">{{ $page->bodyHtml() }}</div>
    @if (auth()->user()?->isAdmin())<p><a class="btn quiet" href="{{ route('admin.pages.edit', $page->slug) }}">Rediger siden</a></p>@endif</div></x-layout>
