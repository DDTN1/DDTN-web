@props(['title' => null, 'description' => 'Det drusiske trossamfunn i Norge: fellesskap, kultur, artikler og arrangementer.'])
<!doctype html>
<html lang="nb">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' – DDTN' : 'DDTN – Det drusiske trossamfunn i Norge' }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</head>
<body>
<a class="skip" href="#innhold">Hopp til innholdet</a>
<header class="site-header">
    <div class="wrap bar">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="44" height="44"><span>DDTN</span></a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="meny">Meny</button>
        <nav id="meny" class="site-nav" aria-label="Hovedmeny">
            @foreach (['about' => 'Om oss', 'faith' => 'Drusisk tro', 'articles' => 'Artikler', 'events' => 'Arrangementer', 'schedule' => 'Timeplan', 'contact' => 'Kontakt'] as $name => $label)
                <a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <span class="nav-account">
                @auth
                    @if (auth()->user()->isEditor())<a href="{{ route('admin.dashboard') }}">Admin</a>@endif
                    <a class="btn small" href="{{ route('account') }}">Min side</a>
                @else
                    <a class="btn small" href="{{ route('login') }}">Logg inn</a>
                @endauth
            </span>
        </nav>
    </div>
</header>
<main id="innhold">
    @if (session('status'))<div class="wrap"><p class="notice" role="status">{{ session('status') }}</p></div>@endif
    {{ $slot }}
</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <h2>Det drusiske trossamfunn i Norge</h2>
            <p>Org.nr. {{ config('ddtn.org_number') }}</p>
            <p><a href="{{ route('privacy') }}">Personvern</a></p>
        </div>
        <div>
            <h2>Kontakt</h2>
            <p><a href="mailto:{{ config('ddtn.contact_email') }}">{{ config('ddtn.contact_email') }}</a><br>
            <a href="tel:{{ str_replace(' ', '', config('ddtn.phone')) }}">{{ config('ddtn.phone') }}</a><br>
            <a href="{{ config('ddtn.map_url') }}" rel="noopener">Vis på kart</a></p>
        </div>
        <div class="vipps">
            <img src="{{ asset('images/vipps.jpg') }}" alt="QR-kode for Vipps" width="88" loading="lazy">
            <div><h2>Støtt arbeidet</h2><p>Vipps til <strong>#{{ config('ddtn.vipps') }}</strong></p></div>
        </div>
    </div>
</footer>
</body>
</html>
