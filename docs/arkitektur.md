# Filstruktur, include-filer og klassebibliotek

## Omfang og plan

Kravet er tolket ut fra funksjonene i prosjektet: innlogging, kundeinnsending,
vedlegg, kundeoversikt og administrativ saksbehandling. Det foreligger ingen
separat liste over obligatoriske klassenavn eller metoder. Klassebiblioteket
nedenfor dekker disse funksjonene og brukes av de eksisterende sidene.

1. Behold offentlige PHP-adresser slik at navigasjon og skjemaer fortsatt virker.
2. Samle oppstart i `includes/bootstrap.php`, og bruk `require_once` med `__DIR__`.
3. Flytt domeneregler og sikkerhetsmekanismer til `src/`, én klasse per fil.
4. Skill kontokonfigurasjon fra logikk, og PHP-maler fra statiske HTML-filer.
5. Test både klassene isolert og hele HTTP-flyten før videre databasearbeid.

Punktene over er implementert. En egen `public/`-mappe er et senere steg sammen
med endret Apache DocumentRoot; dagens XAMPP-adresse beholdes.

```text
config/users.php          Faste demokontoer med passordhasher
includes/bootstrap.php    Laster bibliotek, starter sesjon og kobler objekter
includes/functions.php    Små hjelpere for HTTP og HTML
includes/header.php       Felles navigasjon med rollebasert visning
src/auth.php              Identitet, innlogging, utlogging og lesetilgang
src/sikkerhet.php          Sesjonsinnstillinger, CSRF, tekstkontroll og escaping
src/ticket-validator.php   Feltregler for nye saker
src/vedlegg.php        Validering og lesing av HTTP-opplastinger
src/ticket-repository.php  Lesing og lagring i sesjonen
src/ticket-service.php     Oppretting, filtrering, tildeling, svar og status
create-ticket.php         Behandlingsskript inkludert av index.php
index.php                 Kundeskjema og valideringsmeldinger
login.php / logout.php    HTTP-innganger for autentisering
mine-saker.php            Kundens saksoversikt
admin.php                 Administrativ oversikt og tildeling
ticket-detaljer.php      Detaljer og behandling
vedlegg.php               Tilgangskontrollert filnedlasting
tickets.php               Kompatibel include til bootstrap
header.html               Kommentar som peker til den flyttede navigasjonen
style.css                 Felles utseende
tests/classes.php         Tester klassebiblioteket fra kommandolinjen
tests/http_flow.py        Tester HTTP-flyten med midlertidig PHP-server
```

## Ansvar og bruk av klassene

`Auth` får kontolisten gjennom konstruktøren. `TicketService` får `Auth` og
`TicketRepository`. Det gjør avhengighetene synlige og unngår at saksreglene
må finne globale variabler. Klassene har typede egenskaper og metoder der
verdiene er kjente. Opplastingsdata og CSRF-token godtar ukjent type ved
inngangen slik at manipulerte arrays kan avvises kontrollert.

`TicketRepository` er eneste sted som leser og skriver sakslisten direkte i
sesjonen. Lageret utfører ikke autorisasjon: offentlige sider skal derfor gå
via `TicketService`, som kontrollerer rolle og eierskap. Alle endringer i
sakshistorikken skjer i samme operasjon som selve saksendringen.

`create-ticket.php` er et konkret skript som bruker biblioteket:

1. Last bootstrap og krev kunderolle.
2. Les bare tekstverdier fra POST og kontroller CSRF før behandling.
3. Kall `$ticketService->create($values, $_FILES['vedlegg'] ?? null)`.
4. Klassen validerer felter og vedlegg og setter eierskap fra kontoen.
5. Vis domenefeil i skjemaet eller videresend etter vellykket lagring.

HTML bruker `escape()` ved visning. Hjelperen delegerer til `Sikkerhet`.
Saksdetaljer og vedlegg bruker samme tilgangsfiltrerte `find()`-metode.
Include-stier er faste og bygger aldri på brukerdata. `header.php` har
PHP-endelse slik at serveren ikke leverer malens PHP-kilde som statisk HTML.

## Sikkerhetsvurderinger

| Risiko | Implementert tiltak | Begrensning |
|---|---|---|
| Andres saker leses via gjettet ID | `TicketService::find()` kontrollerer eierskap eller adminrolle; utilgjengelige saker gir 404 | Admin har tilgang til alle demosaker i sesjonen |
| Kunde utfører administrative endringer | Rolle sjekkes både ved HTTP-inngangen og i tjenestens endringsmetoder | Kontolisten er en demo |
| Falske skjemaforespørsler | Endringsskjemaer krever POST og gyldig CSRF-token | CSRF er HTTP-lagets ansvar; nye endringsskript må gjøre samme kontroll |
| Sesjonsfiksering | Strict mode, kun cookies og ny sesjons-ID ved inn-/utlogging | Secure-cookie krever HTTPS; lokal HTTP er tillatt |
| Innsendt HTML kjøres som kode | Tekst escapes i HTML; status-CSS kommer fra en fast liste | Nye visninger må også escape output |
| Skadelig filsti eller falsk filtype | Ekte HTTP-opplasting, faktisk størrelse, MIME og endelse kontrolleres; generert navn | MIME-kontroll er ikke virusskanning |
| Vedlegg kjøres eller vises direkte | Binærdata i serversesjonen; autentisert nedlasting med attachment, nosniff og no-store | Ingen total kvote for vedlegg/saker per sesjon |
| Manipulerte felt og statusverdier | UTF-8- og lengdekontroll, tillatte kategorier/statuser, kontrollerte typer | Nettleserens feltgrenser er kun brukerhjelp |
| Dobbel innsending ved oppdatering | 303-redirect etter vellykket endring | Ikke generell idempotens mot gjentatte POST-kall |

Demoen er ikke produksjonsklar: passordene er offentlig dokumentert, og det
finnes ikke innloggingsbegrensning, varig lagring eller deling av saker mellom
nettlesersesjoner. Ved produksjonssetting trengs blant annet private kontoer,
HTTPS, begrensning av innloggingsforsøk, lagringskvoter og en plan for sletting
av persondata. Ved databaseinnføring skal spørringer parameteriseres, og
ID-generering og samtidige endringer må håndteres av databasen.

## Verifikasjon

Kjør fra prosjektmappen (PHP 8.0 eller nyere med `mbstring` og `fileinfo`, samt
Python 3 for HTTP-testen):

```sh
php tests/classes.php
python3 tests/http_flow.py
find . -name '*.php' -exec php -l {} \;
```

HTTP-testen oppretter en egen lokal server på en ledig port med midlertidig
sesjonsmappe. Den endrer ikke nettleserens eksisterende demosaker. Velg en
annen PHP-binær med miljøvariabelen `PHP_BIN` ved behov. Klassetesten gjør
PHP-advarsler til feil og tester blant annet isolasjon mellom kunder,
rollebytte, feil passord, avviste vedlegg og tillatte statusendringer.
