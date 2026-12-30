<x-admin title="Arrangementer"><x-slot:action><a class="btn" href="{{ route('admin.events.create') }}">Nytt arrangement</a></x-slot:action>
    @if ($events->isEmpty())<p class="empty">Ingen arrangementer ennå.</p>@else<div class="table"><table><thead><tr><th>Tittel</th><th>Når</th><th>Sted</th><th>Synlig for</th><th></th></tr></thead><tbody>
    @foreach ($events as $e)<tr><td>{{ $e->title }}</td><td>{{ $e->starts_at->format('d.m.Y H:i') }}</td><td>{{ $e->place }}</td><td>{{ $e->visibility === 'public' ? 'Alle' : 'Medlemmer' }}</td>
        <td class="row-actions"><a href="{{ route('admin.events.edit', $e) }}">Rediger</a><form method="post" action="{{ route('admin.events.destroy', $e) }}" data-confirm="Slette arrangementet?">@csrf @method('delete')<button class="link red">Slett</button></form></td></tr>@endforeach
    </tbody></table></div>{{ $events->links() }}@endif</x-admin>
