<x-admin :title="$activity->exists ? 'Rediger aktivitet' : 'Ny aktivitet'">
    <form method="post" action="{{ $activity->exists ? route('admin.activities.update', $activity) : route('admin.activities.store') }}" class="panel">@csrf @if ($activity->exists)@method('put')@endif
        <x-select name="weekday" label="Dag" :options="\App\Models\Activity::DAYS" :value="$activity->weekday" />
        <x-field name="starts" label="Fra" type="time" :value="$activity->starts" required /><x-field name="ends" label="Til" type="time" :value="$activity->ends" required />
        <x-field name="title" label="Aktivitet" :value="$activity->title" required maxlength="200" /><x-field name="place" label="Sted" :value="$activity->place" required maxlength="200" />
        <button class="btn">Lagre aktivitet</button></form></x-admin>
