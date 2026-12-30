<x-admin :title="$user->name">
    @isset($link)<div class="notice"><p>Send denne lenken til {{ $user->name }}, og bare dit. Den virker én gang, i 24 timer.</p><p><code class="wrap-code">{{ $link }}</code></p></div>@endisset
    <dl class="facts">
        <dt>Fødselsnummer</dt><dd>{{ match (true) { ! $user->national_id => 'Mangler', $revealed ?? false => $user->national_id, default => substr($user->national_id, 0, 6).' •••••' } }}</dd>
        <dt>Alder</dt><dd>{{ $user->age() !== null ? $user->age().' år' : 'Ukjent' }}</dd>
        <dt>Adresse</dt><dd>@if ($user->address){{ $user->address }}<br>{{ $user->postal_code }} {{ $user->city }}@else Mangler @endif</dd>
        <dt>E-post</dt><dd>{{ $user->email ?? 'Ikke oppgitt' }}</dd>
        <dt>Telefon</dt><dd>{{ $user->phone ?? 'Ikke oppgitt' }}</dd>
        <dt>Rolle og status</dt><dd>{{ \App\Models\User::ROLES[$user->role] }}, {{ mb_strtolower(\App\Models\User::STATUSES[$user->status]) }}</dd>
        <dt>Kontonummer</dt><dd>#{{ $user->id }}</dd>
    </dl>
    <div class="actions">
        @if ($user->national_id && ! ($revealed ?? false))<form method="post" action="{{ route('admin.users.reveal', $user) }}">@csrf<button class="btn quiet">Vis fødselsnummer</button></form>@endif
        @if ($user->isActive())<form method="post" action="{{ route('admin.users.password', $user) }}">@csrf<button class="btn quiet">Lag passordlenke</button></form>@endif
        <a class="btn quiet" href="{{ route('member', $user) }}">Se profilen</a>
    </div>
    <p class="meta">Når du viser et fødselsnummer eller lager en passordlenke, blir det skrevet i loggen.</p>
    <p><a href="{{ route('admin.users') }}">Alle medlemmer</a></p></x-admin>
