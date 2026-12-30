<x-layout title="Galleri"><div class="wrap page"><h1>Galleri</h1>
    @if ($albums->isEmpty())<p class="empty">Ingen bilder her ennå.@guest Noen album er bare for medlemmer. <a href="{{ route('login') }}">Logg inn</a>@endguest</p>@endif
    <div class="albums">@foreach ($albums as $a)<a href="{{ route('album', $a) }}"><img src="{{ route('photo', $a->cover) }}" alt="" loading="lazy"><strong>{{ $a->title }}</strong><span class="meta">{{ $a->photos_count }} {{ $a->photos_count === 1 ? 'bilde' : 'bilder' }}@if ($a->visibility === 'members') · For medlemmer @endif</span></a>@endforeach</div>
    {{ $albums->links() }}</div></x-layout>
