<x-admin title="Oversikt"><dl class="stats">
    @if (auth()->user()->isAdmin())
        <div><dt><a href="{{ route('admin.users', ['status' => 'pending']) }}">Venter på godkjenning</a></dt><dd>{{ $pending }}</dd></div>
        <div><dt><a href="{{ route('admin.messages') }}">Uleste meldinger</a></dt><dd>{{ $unread }}</dd></div>
        <div><dt><a href="{{ route('admin.users', ['status' => 'active']) }}">Aktive medlemmer</a></dt><dd>{{ $active }}</dd></div>
    @endif
    <div><dt><a href="{{ route('admin.articles.index') }}">Publiserte artikler</a></dt><dd>{{ $published }}</dd></div>
    <div><dt>Utkast</dt><dd>{{ $drafts }}</dd></div>
    <div><dt><a href="{{ route('admin.events.index') }}">Kommende arrangementer</a></dt><dd>{{ $upcoming }}</dd></div></dl></x-admin>
