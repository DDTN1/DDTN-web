@php($left = $event->capacity ? max(0, $event->capacity - $attending) : null)
<x-layout :title="$event->title" :description="Str::limit($event->description ?: $event->title, 150)">
    <div class="wrap page event-page">
        <div><p><a href="{{ route('events') }}">Alle arrangementer</a></p><h1>{{ $event->title }}</h1>
            @if ($event->description)<p class="pre body" dir="auto">{{ $event->description }}</p>@endif</div>
        <aside class="panel">
            <dl class="facts">
                <dt>Når</dt><dd>{{ ucfirst($event->starts_at->translatedFormat('l j. F Y')) }}<br>kl. {{ $event->starts_at->format('H:i') }}@if ($event->ends_at)–{{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('H:i') : $event->ends_at->translatedFormat('j. F H:i') }}@endif</dd>
                <dt>Sted</dt><dd>{{ $event->place }}</dd>
                @if ($event->signup && $event->capacity)<dt>Plasser</dt><dd>{{ $left ? $left.' av '.$event->capacity.' ledige' : 'Fullt' }}</dd>@endif
            </dl>
            <x-errors />
            @if ($event->signupOpen())
                @guest<p><a class="btn" href="{{ route('login') }}">Logg inn for å melde deg på</a></p>
                @else
                    @if ($mine)<p class="notice">Du er påmeldt{{ $mine->guests ? ' med '.$mine->guests.($mine->guests === 1 ? ' gjest' : ' gjester') : '' }}.</p>@endif
                    @if ($mine || $left !== 0)
                    <form method="post" action="{{ route('event.join', $event) }}">@csrf @method('put')
                        <x-field name="guests" label="Hvor mange tar du med?" type="number" min="0" max="9" :value="$mine->guests ?? 0" help="Ikke tell med deg selv." required />
                        <button class="btn">{{ $mine ? 'Oppdater påmelding' : 'Meld deg på' }}</button></form>
                    @endif
                    @if ($mine)<form method="post" action="{{ route('event.leave', $event) }}" data-confirm="Vil du melde deg av?">@csrf @method('delete')<button class="link red">Meld deg av</button></form>@endif
                @endguest
            @endif
            <p><a href="{{ route('event.calendar', $event) }}">Legg i kalenderen</a></p>
        </aside>
    </div>
</x-layout>
