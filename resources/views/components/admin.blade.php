@props(['title'])
@php
    $admin = auth()->user()->isAdmin();
    $groups = ['Innhold' => ['admin.articles.index' => 'Artikler', 'admin.events.index' => 'Arrangementer', 'admin.albums.index' => 'Galleri', 'admin.activities.index' => 'Timeplan'] + ($admin ? ['admin.pages' => 'Sider'] : [])];
    if ($admin) {
        $groups['Forening'] = ['admin.users' => 'Medlemmer', 'admin.messages' => 'Meldinger', 'admin.log' => 'Logg'];
        $counts = ['admin.users' => \App\Models\User::where('status', 'pending')->count(), 'admin.messages' => \App\Models\ContactMessage::whereNull('read_at')->count()];
    }
@endphp
<x-layout :title="$title">
    <div class="wrap admin">
        <nav class="side" aria-label="Administrasjon">
            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Oversikt</a>
            @foreach ($groups as $heading => $links)
                <h2>{{ $heading }}</h2>
                @foreach ($links as $name => $label)
                    <a href="{{ route($name) }}" @if (request()->routeIs($name, str_replace('.index', '', $name).'.*')) aria-current="page" @endif>{{ $label }}@if (! empty($counts[$name]))<span class="count" title="Venter på deg">{{ $counts[$name] }}</span>@endif</a>
                @endforeach
            @endforeach
        </nav>
        <div class="admin-main">
            <div class="head"><h1>{{ $title }}</h1>{{ $action ?? '' }}</div>
            <x-errors />
            {{ $slot }}
        </div>
    </div>
</x-layout>
