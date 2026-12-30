<x-layout title="Rediger profil"><div class="wrap narrow page"><h1>Rediger profil</h1><x-errors />
    <form method="post" action="{{ route('account.update') }}" enctype="multipart/form-data" class="panel">@csrf @method('put')
        <x-field name="name" label="Navn" :value="$user->name" required maxlength="120" autocomplete="name" />
        <x-field name="phone" label="Telefon" type="tel" :value="$user->phone" maxlength="30" autocomplete="tel" help="Vises bare for administratorer." />
        <x-field name="city" label="Sted" :value="$user->city" maxlength="80" />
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
