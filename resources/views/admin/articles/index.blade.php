<x-admin title="Artikler"><x-slot:action><a class="btn" href="{{ route('admin.articles.create') }}">Ny artikkel</a></x-slot:action>
    @if ($articles->isEmpty())<p class="empty">Ingen artikler ennå.</p>@else<div class="table"><table><thead><tr><th>Tittel</th><th>Status</th><th>Synlig for</th><th>Skrevet av</th><th></th></tr></thead><tbody>
    @foreach ($articles as $a)<tr><td><a href="{{ route('article', $a) }}">{{ $a->title }}</a></td><td>{{ $a->published_at ? 'Publisert '.$a->published_at->format('d.m.Y') : 'Utkast' }}</td><td>{{ $a->visibility === 'public' ? 'Alle' : 'Medlemmer' }}</td><td>{{ $a->author?->name ?? '–' }}</td>
        <td class="row-actions"><a href="{{ route('admin.articles.edit', $a) }}">Rediger</a><form method="post" action="{{ route('admin.articles.destroy', $a) }}" data-confirm="Slette artikkelen?">@csrf @method('delete')<button class="link red">Slett</button></form></td></tr>@endforeach
    </tbody></table></div>{{ $articles->links() }}@endif</x-admin>
