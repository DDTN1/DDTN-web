<x-layout title="Logg inn"><div class="wrap slim page"><h1>Logg inn</h1>
    <form method="post" action="{{ route('login') }}" class="panel">@csrf <x-errors />
        <x-field name="email" label="E-post" type="email" required autocomplete="username" />
        <x-field name="password" label="Passord" type="password" required autocomplete="current-password" />
        <label class="check"><input type="checkbox" name="remember" value="1"> Husk meg på denne enheten</label>
        <button class="btn">Logg inn</button>
        <p><a href="{{ route('password.request') }}">Glemt passord?</a></p>
    </form><p>Ikke medlem ennå? <a href="{{ route('register') }}">Bli medlem</a></p></div></x-layout>
