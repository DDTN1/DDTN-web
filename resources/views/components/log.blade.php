@props(['log'])
<ul class="lines">@foreach ($log as $l)<li><span>{{ $l->action }}</span><small>{{ $l->user?->name ?? 'Slettet bruker' }}, {{ $l->created_at->format('d.m.Y H:i') }}</small></li>@endforeach</ul>
