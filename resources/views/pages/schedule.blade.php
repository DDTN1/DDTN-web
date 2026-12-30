<x-layout title="Timeplan">
    <div class="wrap page"><h1>Timeplan</h1><p class="lead">Faste aktiviteter hver uke.</p>
        @if ($activities->isEmpty())<p class="empty">Timeplanen er ikke lagt inn ennå.</p>@else
        <div class="table"><table><thead><tr><th>Dag</th><th>Tid</th><th>Aktivitet</th><th>Sted</th></tr></thead><tbody>
            @foreach ($activities as $a)<tr><td>{{ \App\Models\Activity::DAYS[$a->weekday] }}</td><td class="nowrap">{{ $a->starts }}–{{ $a->ends }}</td><td>{{ $a->title }}</td><td>{{ $a->place }}</td></tr>@endforeach
        </tbody></table></div>@endif
    </div>
</x-layout>
