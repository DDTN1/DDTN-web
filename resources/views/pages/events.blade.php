<x-layout title="Arrangementer">
    <div class="wrap page"><h1>Arrangementer</h1>
        @forelse ($upcoming as $event)<x-event-row :event="$event" />@empty<p class="empty">Ingen kommende arrangementer.</p>@endforelse
        @if ($past->isNotEmpty())<h2 class="gap">Tidligere</h2>@foreach ($past as $event)<x-event-row :event="$event" />@endforeach @endif
    </div>
</x-layout>
