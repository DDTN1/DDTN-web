<x-layout title="Kontakt">
    <div class="wrap page split top">
        <div><h1>Kontakt</h1><p class="lead">Har du spørsmål, er du velkommen til å ta kontakt.</p>
            <p>E-post: <a href="mailto:{{ config('ddtn.contact_email') }}">{{ config('ddtn.contact_email') }}</a><br>Telefon: <a href="tel:{{ str_replace(' ', '', config('ddtn.phone')) }}">{{ config('ddtn.phone') }}</a><br><a href="{{ config('ddtn.map_url') }}" rel="noopener">Vis på kart</a></p></div>
        <form method="post" action="{{ route('contact.send') }}" class="panel">@csrf
            <x-errors />
            <x-field name="name" label="Navn" required maxlength="120" autocomplete="name" />
            <x-field name="email" label="E-post" type="email" required autocomplete="email" />
            <x-field name="message" label="Melding" rows="6" required maxlength="5000" />
            <div class="trap" aria-hidden="true"><label>La stå tomt <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <button class="btn">Send melding</button>
        </form>
    </div>
</x-layout>
