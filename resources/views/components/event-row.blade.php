@props(['event'])
<article class="event">
    <time datetime="{{ $event->starts_at->toIso8601String() }}"><strong>{{ $event->starts_at->format('j') }}</strong>{{ $event->starts_at->translatedFormat('M Y') }}</time>
    <div>
        <h3><a href="{{ route('event', $event) }}">{{ $event->title }}</a></h3>
        <p class="meta">{{ $event->starts_at->translatedFormat('l') }} kl. {{ $event->starts_at->format('H:i') }}@if ($event->ends_at)–{{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('H:i') : $event->ends_at->translatedFormat('j. M H:i') }}@endif · {{ $event->place }}@if ($event->visibility === 'members') · For medlemmer @endif</p>
        @if ($event->description)<p>{{ Str::limit($event->description, 160) }}</p>@endif
    </div>
</article>
