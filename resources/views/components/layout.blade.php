@props(['title' => null, 'description' => 'Det drusiske trossamfunn i Norge: fellesskap, kultur, artikler og arrangementer.', 'image' => null])
<!doctype html>
<html lang="nb">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' – DDTN' : 'DDTN – Det drusiske trossamfunn i Norge' }}</title>
    <meta name="description" content="{{ $description }}">
    @if (config('ddtn.noindex'))<meta name="robots" content="noindex">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="DDTN">
    <meta property="og:locale" content="nb_NO">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title ?? 'Det drusiske trossamfunn i Norge' }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $image ?? asset('images/hero.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</head>
<body>
<a class="skip" href="#innhold">Hopp til innholdet</a>
<header class="site-header">
    <div class="wrap bar">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48"><span>DDTN<small>Det drusiske trossamfunn i Norge</small></span></a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="meny">Meny</button>
        <nav id="meny" class="site-nav" aria-label="Hovedmeny">
            @foreach (['about' => 'Om oss', 'faith' => 'Drusisk tro', 'articles' => 'Artikler', 'events' => 'Arrangementer', 'gallery' => 'Galleri', 'contact' => 'Kontakt'] as $name => $label)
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
    <div class="stripe" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
    <div class="wrap">
        <div class="footer-main">
            <div class="footer-about">
                <a class="footer-brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="60" height="60"><span>DDTN<small>Det drusiske trossamfunn i Norge</small></span></a>
                <p>Vi bygger fellesskap, bevarer kulturarv og skaper trygge møteplasser for drusere i Norge.</p>
            </div>
            <nav aria-labelledby="footer-explore">
                <h2 id="footer-explore">Utforsk</h2>
                <ul>
                    @foreach (['about' => 'Om oss', 'faith' => 'Drusisk tro', 'articles' => 'Artikler', 'events' => 'Arrangementer', 'schedule' => 'Timeplan', 'gallery' => 'Galleri'] as $name => $label)
                        <li><a href="{{ route($name) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-labelledby="footer-member">
                <h2 id="footer-member">Medlemskap</h2>
                <ul>
                    @auth
                        <li><a href="{{ route('account') }}">Min side</a></li>
                        <li><a href="{{ route('members') }}">Medlemmer</a></li>
                    @else
                        <li><a href="{{ route('register') }}">Bli medlem</a></li>
                        <li><a href="{{ route('login') }}">Logg inn</a></li>
                    @endauth
                    <li><a href="{{ route('statutes') }}">Vedtekter</a></li>
                </ul>
            </nav>
            <div>
                <h2>Kontakt</h2>
                <ul>
                    <li><a href="mailto:{{ config('ddtn.contact_email') }}">{{ config('ddtn.contact_email') }}</a></li>
                    <li><a href="tel:{{ str_replace(' ', '', config('ddtn.phone')) }}">{{ config('ddtn.phone') }}</a></li>
                    <li><a href="{{ config('ddtn.map_url') }}" rel="noopener">Vis på kart</a></li>
                    <li><a href="{{ route('contact') }}">Send oss en melding</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-vipps">
            <img src="{{ asset('images/vipps.jpg') }}" alt="QR-kode for Vipps" width="92" height="92" loading="lazy">
            <div><h2>Støtt arbeidet vårt</h2><p>Skann koden, eller send et beløp til Vipps-nummeret.</p></div>
            <p class="vipps-number"><small>Vipps</small>{{ config('ddtn.vipps') }}</p>
        </div>
        <div class="footer-bottom">
            <p>© {{ date('Y') }} DDTN. Org.nr. {{ config('ddtn.org_number') }}</p>
            <ul><li><a href="{{ route('privacy') }}">Personvern</a></li><li><a href="#">Til toppen</a></li></ul>
        </div>
    </div>
</footer>
</body>
</html>
