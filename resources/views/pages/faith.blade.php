<x-layout title="Drusisk tro" description="Kort om drusisk tro, historie og hvor drusere bor.">
    <div class="wrap page">
        <h1>Kort om drusisk tro</h1>
        @foreach ([
            ['flagg.png', 'Det drusiske flagget', 'Gud er én', 'Druserne kaller seg al-Muwahhidun, de som bekjenner Guds enhet. Gud er én, udelelig og uten menneskelig form. De fem fargene i flagget og stjernen står for fem prinsipper: fornuften, sjelen, ordet, årsaken og virkningen.'],
            ['nabi-shuayb.jpg', 'Helligdommen Nabi Shuayb', 'Etikk i sentrum', 'Å snakke sant er det første budet i drusisk tro. Det andre er å beskytte og hjelpe hverandre. Troen måles i handling: hvordan du lever, og hvordan du behandler andre.'],
            ['fellesskap.jpg', 'Drusisk fellesskap', 'Fellesskap og identitet', 'Man blir druser ved å bli født inn i fellesskapet, og druserne driver ikke misjon. Noen er innviet og studerer skriftene. De kalles uqqal, og både kvinner og menn kan bli det. Gjestfrihet og samhold er felles for alle.'],
            ['nabi-ayoub.jpg', 'Helligdommen Nabi Ayoub', 'Historisk bakgrunn', 'Læren ble forkynt i Kairo fra 1017 og spredte seg til fjellene i dagens Libanon og Syria. I 1043 ble det slått fast at ingen nye skulle tas opp. Siden har druserne levd som minoritet og tatt vare på troen i sine egne samfunn.'],
            ['suwayda.jpg', 'Suwayda i Syria', 'Hvor drusere bor', 'De fleste bor i Syria og Libanon. Det er også drusiske samfunn i Israel, på Golanhøydene, i Jordan og i mange andre land, blant dem Venezuela og USA. Anslagene for hele verden går fra 800 000 til to millioner. I Norge er fellesskapet mindre.'],
        ] as [$image, $alt, $heading, $text])
            <section class="split topic"><img src="{{ asset('images/'.$image) }}" alt="{{ $alt }}" loading="lazy"><div><h2>{{ $heading }}</h2><p>{{ $text }}</p></div></section>
        @endforeach
        <p><a class="btn" href="{{ route('articles') }}">Les mer i artiklene</a></p>
    </div>
</x-layout>
