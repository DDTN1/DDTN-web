<x-layout :title="$album->title"><div class="wrap page"><p><a href="{{ route('gallery') }}">Alle album</a></p><h1>{{ $album->title }}</h1>
    @if ($album->description)<p class="lead pre">{{ $album->description }}</p>@endif
    @if ($album->photos->isEmpty())<p class="empty">Ingen bilder i albumet ennå.</p>@endif
    <div class="photos">@foreach ($album->photos as $p)<a href="{{ route('photo', $p) }}"><img src="{{ route('photo', $p) }}" alt="Bilde {{ $loop->iteration }} fra {{ $album->title }}" loading="lazy"></a>@endforeach</div></div></x-layout>
