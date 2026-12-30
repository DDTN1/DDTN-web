<x-layout title="Rediger profil"><div class="wrap narrow page"><h1>Rediger profil</h1><x-errors />
    <form method="post" action="{{ route('account.update') }}" enctype="multipart/form-data" class="panel">@csrf @method('put')
        <x-field name="name" label="Navn" :value="$user->name" required maxlength="120" autocomplete="name" />
        @if ($user->national_id)
            <dl class="facts"><dt>Fødselsnummer</dt><dd>{{ substr($user->national_id, 0, 6) }} •••••</dd><dt>Alder</dt><dd>{{ $user->age() }} år</dd></dl>
        @else
            <x-field name="national_id" label="Fødselsnummer" required inputmode="numeric" maxlength="14" autocomplete="off" help="11 sifre. Lagres kryptert, og kan ikke endres etterpå." />
        @endif
        <x-field name="address" label="Adresse" :value="$user->address" required maxlength="200" autocomplete="street-address" help="Vises bare for administratorer." />
        <div class="pair"><x-field name="postal_code" label="Postnummer" :value="$user->postal_code" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="postal-code" /><x-field name="city" label="Poststed" :value="$user->city" required maxlength="80" autocomplete="address-level2" help="Vises på profilen din." /></div>
        <x-field name="phone" label="Telefon (valgfritt)" type="tel" :value="$user->phone" maxlength="30" autocomplete="tel" help="Kan brukes til å logge inn. Vises bare for administratorer." />
        <x-field name="email" label="E-post (valgfritt)" type="email" :value="$user->email" autocomplete="email" help="Kan brukes til å logge inn og få nytt passord. Vises bare for administratorer." />
        <x-field name="profile_password" label="Passordet ditt" type="password" autocomplete="current-password" help="Bare nødvendig når du endrer e-posten." />
        <x-field name="bio" label="Om meg" :value="$user->bio" rows="5" maxlength="2000" dir="auto" />
        <x-field name="image" label="Profilbilde" type="file" accept="image/jpeg,image/png,image/webp" />
        @if ($user->photo_path)<label class="check"><input type="checkbox" name="remove_image" value="1"> Fjern bildet</label>@endif
        <x-select name="visibility" label="Hvem kan se profilen?" :options="\App\Models\User::VISIBILITIES" :value="$user->visibility" help="«Alle på internett» viser at du er medlem av et trossamfunn, også for folk uten konto." />
        <button class="btn">Lagre profil</button></form>
    <h2 class="gap">Bytt passord</h2>
    <form method="post" action="{{ route('account.password') }}" class="panel">@csrf @method('put')
        <x-field name="current_password" label="Nåværende passord" type="password" required autocomplete="current-password" />
        <x-field name="password" label="Nytt passord" type="password" required minlength="10" autocomplete="new-password" help="Minst 10 tegn, med bokstaver og tall." />
        <x-field name="password_confirmation" label="Gjenta nytt passord" type="password" required autocomplete="new-password" />
        <button class="btn">Bytt passord</button></form>
    <h2 class="gap">Mine data</h2><p><a href="{{ route('account.export') }}">Last ned opplysningene mine</a></p>
    <form method="post" action="{{ route('account.destroy') }}" class="panel" data-confirm="Vil du slette kontoen for godt?">@csrf @method('delete')
        <p>Når du sletter kontoen, fjernes profilen og bildet ditt for godt.</p>
        <div class="field"><label for="delete_password">Passord</label><input id="delete_password" type="password" name="current_password" required autocomplete="current-password"></div>
        <button class="btn danger">Slett kontoen</button></form></div></x-layout>
