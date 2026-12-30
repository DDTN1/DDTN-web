<x-layout title="Bli medlem"><div class="wrap slim page"><h1>Bli medlem</h1><p class="lead">En administrator godkjenner kontoen før du kan logge inn.</p>
    <form method="post" action="{{ route('register') }}" class="panel">@csrf <x-errors />
        <x-field name="name" label="Navn" required maxlength="120" autocomplete="name" />
        <x-field name="national_id" label="Fødselsnummer" required inputmode="numeric" maxlength="14" autocomplete="off" help="11 sifre. Lagres kryptert, og vises aldri til andre medlemmer." />
        <x-field name="address" label="Adresse" required maxlength="200" autocomplete="street-address" />
        <div class="pair"><x-field name="postal_code" label="Postnummer" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="postal-code" /><x-field name="city" label="Poststed" required maxlength="80" autocomplete="address-level2" /></div>
        <x-field name="email" label="E-post (valgfritt)" type="email" autocomplete="email" help="Trengs for å få nytt passord på egen hånd." />
        <x-field name="phone" label="Telefon (valgfritt)" type="tel" maxlength="30" autocomplete="tel" />
        <x-field name="password" label="Passord" type="password" required minlength="10" autocomplete="new-password" help="Minst 10 tegn, med bokstaver og tall." />
        <x-field name="password_confirmation" label="Gjenta passord" type="password" required autocomplete="new-password" />
        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>Jeg samtykker til at DDTN lagrer opplysningene mine, også fødselsnummeret og at jeg søker medlemskap i et trossamfunn. <a href="{{ route('privacy') }}">Les om personvern</a></span></label>
        <button class="btn">Send registrering</button>
    </form></div></x-layout>
