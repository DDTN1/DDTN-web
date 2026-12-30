<x-layout :title="$member->name">
    <div class="wrap narrow page">
        <div class="person"><x-avatar :user="$member" :size="120" /><div><h1>{{ $member->name }}</h1>@if ($member->city)<p class="lead">{{ $member->city }}</p>@endif</div></div>
        @if ($member->bio)<p class="pre" dir="auto">{{ $member->bio }}</p>@else<p class="empty">Ingen tekst er lagt inn.</p>@endif
        @if (auth()->id() === $member->id)<p><a class="btn" href="{{ route('account.edit') }}">Rediger profil</a></p>@endif
    </div>
</x-layout>
