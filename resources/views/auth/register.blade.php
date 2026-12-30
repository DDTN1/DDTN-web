<x-layout title="Bli medlem"><div class="wrap slim page"><h1>Bli medlem</h1><p class="lead">En administrator godkjenner kontoen før du kan logge inn.</p>
    <form method="post" action="{{ route('register') }}" class="panel">@csrf <x-errors />
        <x-field name="name" label="Navn" required maxlength="120" autocomplete="name" />
        <x-field name="email" label="E-post" type="email" required autocomplete="username" />
        <x-field name="password" label="Passord" type="password" required minlength="10" autocomplete="new-password" help="Minst 10 tegn, med bokstaver og tall." />
        <x-field name="password_confirmation" label="Gjenta passord" type="password" required autocomplete="new-password" />
        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>Jeg samtykker til at DDTN lagrer opplysningene mine, også at jeg søker medlemskap i et trossamfunn. <a href="{{ route('privacy') }}">Les om personvern</a></span></label>
        <button class="btn">Send registrering</button>
    </form></div></x-layout>
