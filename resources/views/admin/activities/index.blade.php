<x-admin title="Timeplan"><x-slot:action><a class="btn" href="{{ route('admin.activities.create') }}">Ny aktivitet</a></x-slot:action>
    @if ($activities->isEmpty())<p class="empty">Ingen faste aktiviteter ennå.</p>@else<div class="table"><table><thead><tr><th>Dag</th><th>Tid</th><th>Aktivitet</th><th>Sted</th><th></th></tr></thead><tbody>
    @foreach ($activities as $a)<tr><td>{{ \App\Models\Activity::DAYS[$a->weekday] }}</td><td class="nowrap">{{ $a->starts }}–{{ $a->ends }}</td><td>{{ $a->title }}</td><td>{{ $a->place }}</td>
        <td class="row-actions"><a href="{{ route('admin.activities.edit', $a) }}">Rediger</a><form method="post" action="{{ route('admin.activities.destroy', $a) }}" data-confirm="Slette aktiviteten?">@csrf @method('delete')<button class="link red">Slett</button></form></td></tr>@endforeach
    </tbody></table></div>@endif</x-admin>
