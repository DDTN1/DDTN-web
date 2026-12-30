<x-layout title="Nytt passord"><div class="wrap slim page"><h1>Velg nytt passord</h1>
    <form method="post" action="{{ $action }}" class="panel">@csrf <x-errors />
        <x-field name="password" label="Nytt passord" type="password" required minlength="10" autocomplete="new-password" help="Minst 10 tegn, med bokstaver og tall." />
        <x-field name="password_confirmation" label="Gjenta passord" type="password" required autocomplete="new-password" />
        <button class="btn">Lagre passord</button></form></div></x-layout>
