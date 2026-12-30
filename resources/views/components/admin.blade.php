@props(['title'])
<x-layout :title="$title">
    <div class="wrap admin">
        <nav class="tabs" aria-label="Administrasjon">
            @foreach (['admin.dashboard' => 'Oversikt', 'admin.articles.index' => 'Artikler', 'admin.events.index' => 'Arrangementer', 'admin.activities.index' => 'Timeplan'] + (auth()->user()->isAdmin() ? ['admin.users' => 'Medlemmer', 'admin.messages' => 'Meldinger'] : []) as $name => $label)
                <a href="{{ route($name) }}" @if (request()->routeIs($name, str_replace('.index', '.*', $name))) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="head"><h1>{{ $title }}</h1>{{ $action ?? '' }}</div>
        <x-errors />
        {{ $slot }}
    </div>
</x-layout>
