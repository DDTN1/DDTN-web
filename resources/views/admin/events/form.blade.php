<x-admin :title="$event->exists ? 'Rediger arrangement' : 'Nytt arrangement'">
    <form method="post" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" class="panel">@csrf @if ($event->exists)@method('put')@endif
        <x-field name="title" label="Tittel" :value="$event->title" required maxlength="200" />
        <x-field name="starts_at" label="Starter" type="datetime-local" :value="$event->starts_at?->format('Y-m-d\TH:i')" required />
        <x-field name="ends_at" label="Slutter (valgfritt)" type="datetime-local" :value="$event->ends_at?->format('Y-m-d\TH:i')" />
        <x-field name="place" label="Sted" :value="$event->place" required maxlength="200" />
        <x-field name="description" label="Beskrivelse" :value="$event->description" rows="5" dir="auto" />
        <x-select name="visibility" label="Synlig for" :options="['public' => 'Alle', 'members' => 'Bare medlemmer']" :value="$event->visibility" />
        <button class="btn">Lagre arrangement</button></form></x-admin>
