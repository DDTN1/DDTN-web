<x-layout title="Medlemmer">
    <div class="wrap page"><h1>Medlemmer</h1><p class="lead">Her ser du medlemmer som har valgt å vise profilen sin.</p>
        @if ($members->isEmpty())<p class="empty">Ingen har åpnet profilen sin ennå. Du kan åpne din egen under <a href="{{ route('account.edit') }}">Rediger profil</a>.</p>@endif
        <ul class="people">@foreach ($members as $m)<li><a href="{{ route('member', $m) }}"><x-avatar :user="$m" /><span><strong>{{ $m->name }}</strong>{{ $m->city }}</span></a></li>@endforeach</ul>
        {{ $members->links() }}
    </div>
</x-layout>
