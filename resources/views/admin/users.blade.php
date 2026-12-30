<x-admin title="Medlemmer">
    <form class="filter" method="get"><input type="search" name="sok" value="{{ is_string(request('sok')) ? request('sok') : '' }}" placeholder="Søk på navn eller e-post" aria-label="Søk på navn eller e-post">
        <select name="status" aria-label="Status"><option value="">Alle</option>@foreach (\App\Models\User::STATUSES as $k => $t)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $t }}</option>@endforeach</select><button class="btn quiet">Søk</button></form>
    <p class="meta">Redaktører kan publisere artikler, arrangementer og timeplan. Administratorer kan i tillegg styre medlemmer og lese meldinger.</p>
    @if ($users->isEmpty())<p class="empty">Ingen treff.</p>@else<div class="table"><table><thead><tr><th>Navn</th><th>Registrert</th><th>Rolle og status</th><th></th></tr></thead><tbody>
    @foreach ($users as $u)<tr><td><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a><br><small>{{ collect([$u->email, $u->phone])->filter()->implode(' · ') ?: 'Ingen e-post eller telefon' }}</small></td><td>{{ $u->created_at->format('d.m.Y') }}</td>
        @if ($u->is(auth()->user()))<td>{{ \App\Models\User::ROLES[$u->role] }} (deg)</td><td></td>@else
        <td><form class="inline" method="post" action="{{ route('admin.users.update', $u) }}">@csrf @method('put')
            <select name="role" aria-label="Rolle for {{ $u->name }}">@foreach (\App\Models\User::ROLES as $k => $t)<option value="{{ $k }}" @selected($u->role === $k)>{{ $t }}</option>@endforeach</select>
            @if ($u->status === 'pending')<button class="btn small" name="status" value="active">Godkjenn</button>@else<select name="status" aria-label="Status for {{ $u->name }}">@foreach (['active', 'blocked'] as $k)<option value="{{ $k }}" @selected($u->status === $k)>{{ \App\Models\User::STATUSES[$k] }}</option>@endforeach</select><button class="btn small quiet">Lagre</button>@endif</form></td>
        <td><form method="post" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Slette kontoen til {{ $u->name }} for godt?">@csrf @method('delete')<button class="link red">Slett</button></form></td>@endif</tr>@endforeach
    </tbody></table></div>{{ $users->links() }}@endif</x-admin>
