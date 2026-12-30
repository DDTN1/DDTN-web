<x-layout title="Glemt passord"><div class="wrap slim page"><h1>Glemt passord</h1><p class="lead">Skriv e-posten din, så sender vi en lenke. Har du ikke registrert e-post, kan en administrator hjelpe deg. <a href="{{ route('contact') }}">Ta kontakt</a></p>
    <form method="post" action="{{ route('password.email') }}" class="panel">@csrf <x-errors />
        <x-field name="email" label="E-post" type="email" required autocomplete="username" /><button class="btn">Send lenke</button></form></div></x-layout>
