<x-layout title="Drusisk tro" description="Kort om drusisk tro, historie og hvor drusere bor.">
    <div class="wrap page">
        <h1>Kort om drusisk tro</h1>
        @foreach ([
            ['flagg.png', 'Det drusiske flagget', 'Enhetens folk (ahl al-tawḥīd)', 'Drusere omtaler seg som ahl al-tawḥīd, Enhetens folk. Gud forstås som én, udelelig og uten form eller menneskelige egenskaper.'],
            ['nabi-shuayb.jpg', 'Helligdommen Nabi Shuayb', 'Etikk i sentrum', 'Troen legger stor vekt på moral, ærlighet, respekt og ansvar. Menneskets verdi måles etter handling og hvordan man behandler andre.'],
            ['fellesskap.jpg', 'Drusisk fellesskap', 'Fellesskap og identitet', 'Tradisjoner handler ofte om samhold, gjestfrihet og å bevare kulturarv. Drusisk religion er tradisjonelt lukket, og identiteten føres videre i familier.'],
            ['nabi-ayoub.jpg', 'Helligdommen Nabi Ayoub', 'Historisk bakgrunn', 'Drusisk tro oppstod i Midtøsten på 1000-tallet og utviklet seg til et eget religiøst fellesskap. Historisk har drusere ofte levd som minoritet og derfor beskyttet sin tro og kultur.'],
            ['suwayda.jpg', 'Suwayda i Syria', 'Hvor drusere bor', 'De fleste drusere bor i Syria, Libanon, Israel og Jordan. Det finnes også drusere i Europa, Amerika og Australia, og et mindre fellesskap i Norge.'],
        ] as [$image, $alt, $heading, $text])
            <section class="split topic"><img src="{{ asset('images/'.$image) }}" alt="{{ $alt }}" loading="lazy"><div><h2>{{ $heading }}</h2><p>{{ $text }}</p></div></section>
        @endforeach
    </div>
</x-layout>
