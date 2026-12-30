<x-admin title="Oversikt">
    <dl class="stats">
        @if (auth()->user()->isAdmin())<div><dt><a href="{{ route('admin.users', ['status' => 'active']) }}">Aktive medlemmer</a></dt><dd>{{ $active }}</dd></div>@endif
        <div><dt><a href="{{ route('admin.events.index') }}">Kommende arrangementer</a></dt><dd>{{ $upcoming }}</dd></div>
        <div><dt><a href="{{ route('admin.articles.index') }}">Publiserte artikler</a></dt><dd>{{ $published }}</dd></div>
        <div><dt>Utkast</dt><dd>{{ $drafts }}</dd></div>
    </dl>
    <p class="actions"><a class="btn" href="{{ route('admin.articles.create') }}">Ny artikkel</a> <a class="btn quiet" href="{{ route('admin.events.create') }}">Nytt arrangement</a> <a class="btn quiet" href="{{ route('admin.albums.create') }}">Nytt album</a></p>
    <div class="split top gap">
        @if (auth()->user()->isAdmin())
            <section><h2>Venter på deg</h2>
                @if ($waiting->isEmpty() && ! $unread)<p class="empty">Alt er behandlet.</p>@endif
                <ul class="lines">
                    @foreach ($waiting as $u)<li><span><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a><br><small>Søkte {{ $u->created_at->translatedFormat('j. F') }}</small></span><form method="post" action="{{ route('admin.users.update', $u) }}">@csrf @method('put')<input type="hidden" name="role" value="member"><button class="btn small" name="status" value="active">Godkjenn</button></form></li>@endforeach
                    @if ($unread)<li><span>{{ $unread }} {{ $unread === 1 ? 'ulest melding' : 'uleste meldinger' }}</span><a href="{{ route('admin.messages') }}">Les</a></li>@endif
                </ul></section>
        @endif
        <section><h2>Påmeldinger</h2>
            @if ($events->isEmpty())<p class="empty">Ingen kommende arrangementer.</p>@endif
            <ul class="lines">@foreach ($events as $e)<li><span>{{ $e->title }}<br><small>{{ $e->starts_at->translatedFormat('j. F') }}</small></span>@if ($e->signup)<a href="{{ route('admin.events.signups', $e) }}">{{ $e->signups_count + $e->signups_sum_guests }}{{ $e->capacity ? ' av '.$e->capacity : ' påmeldt' }}</a>@else<small>Uten påmelding</small>@endif</li>@endforeach</ul></section>
    </div>
    @if (auth()->user()->isAdmin() && $log->isNotEmpty())<section class="gap"><div class="head"><h2>Siste endringer</h2><a href="{{ route('admin.log') }}">Hele loggen</a></div><x-log :log="$log" /></section>@endif
</x-admin>
