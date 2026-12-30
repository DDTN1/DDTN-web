# DDTN: nettside og medlemsportal

Laravel 13, PHP 8.3 og MySQL/MariaDB. Ingen byggesteg for CSS eller JavaScript.

## Roller

| Rolle | Kan |
| --- | --- |
| Medlem | Egen side og profil, se medlemsinnhold |
| Redaktør | Også artikler, arrangementer med påmelding, galleri og timeplan |
| Administrator | Også godkjenne medlemmer, gi roller, lese meldinger, redigere faste sider og se loggen |

Nye kontoer må godkjennes. Profiler er private til medlemmet velger noe annet.

## Kjøre lokalt

```sh
composer setup
php artisan migrate:fresh --seed   # sletter lokal database og legger inn eksempeldata
php artisan serve
```

Eksempelbrukere (bare lokalt): `admin@example.test`, `redaktor@example.test`, `medlem@example.test`. Passord: `password`.

Tester: `php artisan test`

Artiklene i `resources/content/articles` legges inn som utkast med `php artisan ddtn:articles`.

## Produksjon

1. Domenet må peke på mappen `public/`, aldri på prosjektmappen.
2. Lag `.env` på serveren fra `.env.example` med `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `SESSION_SECURE_COOKIE=true`, databasen og e-post (SMTP).
3. `composer install --no-dev --optimize-autoloader`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan optimize`.
4. Registrer deg på nettsiden, og kjør `php artisan ddtn:admin din@epost.no`.

På en testadresse settes `DDTN_NOINDEX=true`, så siden ikke vises i søkemotorer.

Innlogging skjer med fødselsnummer, e-post eller telefon, og passord.

**`APP_KEY` må tas vare på et trygt sted.** Uten den kan ikke fødselsnumre og adresser leses, og innlogging med fødselsnummer slutter å virke. Ikke bytt den etter at medlemmer er registrert.

Ta sikkerhetskopi av databasen og `storage/app/private` (opplastede bilder).
