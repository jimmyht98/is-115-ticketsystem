# Saklig – IS-115 Ticketsystem

**Saklig** er et kundeservicesystem utviklet som skoleprosjekt i IS-115.
Kunder sender inn saker og følger svar og status, mens support behandler sakene
med en egen administratorkonto. Alt samles på ett sted: saker, meldinger,
vedlegg og statusendringer.

Løsningen er bygget med PHP og MySQL og kjører lokalt i XAMPP. E-post demonstreres
med den lokale testinnboksen Mailpit. Prosjektet er ferdigstilt for lokal bruk og
demonstrasjon, ikke satt opp som en offentlig produksjonstjeneste.

**Utviklet av:** Jimmy og Mina Remseth.

## Innhold

- [Funksjonalitet og brukerroller](#funksjonalitet-og-brukerroller)
- [Brukergrensesnitt og design](#brukergrensesnitt-og-design)
- [Endringslogg](#endringslogg)
- [Teknologi og krav](#teknologi-og-krav)
- [Kom i gang](#kom-i-gang)
- [Konfigurasjon og e-post](#konfigurasjon-og-e-post)
- [Prosjektstruktur](#prosjektstruktur)
- [Database](#database)
- [Sikkerhet og validering](#sikkerhet-og-validering)
- [Testing og demonstrasjon](#testing-og-demonstrasjon)
- [Avgrensninger](#avgrensninger)

## Funksjonalitet og brukerroller

| Område | Kunde | Administrator/support |
|---|---|---|
| Konto | Registrere seg, logge inn og tilbakestille passord | Logge inn med egen adminkonto og tilbakestille passord |
| Saksoversikt | Søk i egne saker etter navn, saksnummer eller emne; filtrer på status og sorter stigende/synkende | Samme søk og filtre for alle saker, med nøkkeltall øverst |
| Ny sak | Sende inn navn, e-post, kategori, emne, beskrivelse og vedlegg | – |
| Saksbehandling | Lese svar, historikk og status | Ta en ledig sak, svare og endre status |
| Vedlegg | Laste opp og ned vedlegg til egne saker | Laste ned vedlegg til alle saker |
| Varsler | Bekreftelse på ny sak og varsel ved svar/statusendring | Varsel om nye saker |
| Snarvei | Lenke til sist besøkte sak øverst i **Mine saker** | Lenke til sist besøkte sak øverst i adminoversikten |

- **Statuser:** Åpen, Under behandling, Løst.
- **Kategorier:** Teknisk støtte, Betaling og faktura, Generelt.

Når en sak sendes inn, viser nettsiden en bekreftelse med saksnummer. E-post er et
tillegg; kunden trenger ikke lese e-post for å se at saken er registrert.

## Brukergrensesnitt og design

Utseendet er samlet i ett stilark, [style.css](style.css), med farger og avstander
definert som CSS-variabler øverst i filen.

**Profil.** Ordmerket «Saklig.» med gult punktum og slagordet «Kundeservice, rett på sak»
går igjen på alle sider. Fargene er petroleumsblå på en varm, lys bakgrunn.

**Innlogging og registrering.** Delt skjerm: et mørkt Saklig-panel til venstre og
skjemaet til høyre ([includes/auth-panel.php](includes/auth-panel.php)). Samme oppsett
brukes for innlogging, registrering, glemt passord og nytt passord. På mobil krymper
panelet til en smal topplinje.

**Sidene etter innlogging:**

| Side | Hva brukeren ser |
|---|---|
| Toppfelt | Følger med ved rulling, markerer aktiv side og viser hvem som er innlogget |
| Opprett sak | Skjema med en «Slik fungerer det»-boks som forklarer saksgangen i tre trinn |
| Mine saker | Tydelig knapp for ny sak, søk/filter/sortering, antall treff, norsk datoformat og hjelpetekst når listen er tom |
| Admin | Nøkkeltall (venter på behandler, åpne, under behandling, løst), samme søk/filter/sortering og dempet «Ikke tildelt» |
| Saksdetaljer | Statusmerke ved tittelen og historikk som samtaletråd: kunden til venstre, support til høyre, hendelser midtstilt |

**Tilgjengelighet.** «Hopp til innholdet»-lenke, synlig fokusmarkering, fargede statusmerker
med tekst (ikke bare farge), skjulte tabelltekster for skjermlesere, respekt for
«redusert bevegelse» og oppsett som fungerer ned til mobilbredde.

Stilarket lenkes med et versjonsstempel (`style.css?v=…`), slik at nettleseren
henter ny CSS automatisk når filen endres.

## Endringslogg

Prosjektet ble bygget i fem sprinter, ferdigstilt og deretter videreutviklet.

### Sprint 1 – Sider og navigasjon
- Grunnleggende HTML-sider for kundeskjema, saksoversikt og saksdetaljer.
- Felles toppmeny.
- Faste lister for kategorier og prioriteter.

### Sprint 2 – PHP-behandling
- Skjemaene behandles med PHP og valideres på serveren.
- Saker lagres midlertidig i sesjonen.
- Bruk av style.css ble implementert.

### Sprint 3 – Klassebibliotek, filstruktur og sikkerhet
- Forretningsregler, lagring og sikkerhet er flyttet fra sidene til klasser i `src/`.
- Felles oppstart og hjelpefunksjoner i `includes/`.
- CSRF-token, HTML-escaping og rollekontroll.

### Sprint 4 – Database og brukerhåndtering
- **MySQL:** én gjenbrukt `mysqli`-tilkobling med unntak og `utf8mb4`.
- **Registrering:** egne kontoer med unike brukernavn/e-postadresser og hashede passord erstatter faste demokontoer.
- **Roller:** rollen leses fra databasen; registrering gir alltid kunderolle, og admin opprettes fra terminalen.
- **Glemt passord:** e-postlenke med tilfeldig token, 30 minutters gyldighet og engangsbruk.
- **Varig lagring:** saker, historikk og vedlegg er flyttet fra sesjonen til MySQL.
- **Samtidige endringer:** versjonsnummer hindrer at to administratorer overskriver hverandre.
- **Brukergrensesnitt:** ble bedre og UX-layouten ble forbedret.

### Sprint 5 – Integrasjoner og datautveksling
- **Vedlegg:** originale filnavn bevares, også med norske tegn.
- **E-postvarsler:** PHPMailer sender passordlenker og saksvarsler til Mailpit.
- **Historikk:** logging av hendelser.

### Ferdigstilling
- **Nytt design og bedre brukeropplevelse:** se [Brukergrensesnitt og design](#brukergrensesnitt-og-design).
- **Opprydding:** fjernet `header.html`, `tickets.php`, gammel `create-ticket.php`,
  demokontoene i `config/users.php`, Docker-oppsett, sesjonsimport og kolonnen `legacy_key`.
- **Refaktorering:** gjentatt passord- og testkode er samlet i felles filer.
- **Dokumentasjon:** kodekommentarer i alle filer, denne README-en og
  [arkitekturdokumentet](docs/arkitektur.md).
- **Tester:** automatiserte tester for brukere, saker, e-post og vedlegg.

### Videreutvikling
- **Søk, filter og sortering:** «Mine saker» og adminoversikten har et felles søkeskjema
  ([includes/ticket-filters.php](includes/ticket-filters.php)). Søk på kundenavn, emne eller
  saksnummer, filtrer på status og sorter på saksnummer, kundenavn eller emne. Valgene ligger
  i adressen, så søket kan bokmerkes og beholdes etter at en sak er tatt. Logikken ligger i
  klassen `TicketList`.
- **Sist besøkte sak:** en cookie husker siste sak brukeren åpnet, og oversiktene viser en
  snarvei til den ([includes/last-visited-ticket.php](includes/last-visited-ticket.php)).
  Logikken ligger i klassen `LastVisitedTicket`. Se [Sikkerhet og validering](#sikkerhet-og-validering).
- **Større vedlegg:** grensen er økt fra 2 MB til 6 MB.
- **Tester:** nye tester for søk/sortering og sist besøkte sak.

## Teknologi og krav

| Teknologi | Bruk |
|---|---|
| PHP 8.0+ | Sidelogikk og klasser. Krever `mysqli`, `mbstring`, `fileinfo` og `openssl` |
| MySQL/MariaDB (InnoDB) | Kontoer, passordlenker og saker. Administreres med phpMyAdmin |
| Apache via XAMPP | Lokal webserver |
| HTML5 og CSS | Brukergrensesnitt, uten JavaScript-rammeverk |
| Composer og PHPMailer | E-postsending |
| Mailpit | Lokal testinnboks for e-post |
| Git | Versjonskontroll |

Vedlegg kan være PDF, JPG/JPEG eller PNG på inntil **6 MB**. Tre innstillinger utenfor
prosjektet må tillate dette:

| Innstilling | Fil i XAMPP (Mac) | Krav | Eksempel |
|---|---|---|---|
| `upload_max_filesize` | `/Applications/XAMPP/xamppfiles/etc/php.ini` | Minst 6 MB | `8M` |
| `post_max_size` | Samme `php.ini` | Større enn filen pluss skjemaet | `8M` |
| `max_allowed_packet` under `[mysqld]` | `/Applications/XAMPP/xamppfiles/etc/my.cnf` | Større enn vedlegget, fordi filen lagres i databasen | `16M` |

XAMPP leveres med `max_allowed_packet=1M` under `[mysqld]`. Da stopper MySQL vedlegg på over
omtrent 1 MB når saken lagres. Disse filene er ikke en del av Git-repoet, så **alle som kjører
prosjektet må endre dem på sin egen maskin**. Start Apache og MySQL på nytt i XAMPP etterpå.
På Windows ligger filene i `C:\xampp\php\php.ini` og `C:\xampp\mysql\bin\my.ini`.

## Kom i gang

### Starte det eksisterende lokale prosjektet

1. Start **Apache** og **MySQL** i XAMPP.
2. Start Mailpit i terminalen: `mailpit`.
3. Åpne nettsiden: `http://localhost/is-115-ticketsystem/`.
4. Åpne testinnboksen: `http://localhost:8025`.
5. Registrer en bruker med brukernavn, e-post og passord.
6. Logg inn som kunde. Bruk et privat vindu eller en annen nettleser for support.

Den lokale administratorkontoen har brukernavnet **support** og e-postadressen
`support@example.test`. Passordet står ikke i dokumentasjonen. Bruk **Glemt passord**
med denne adressen hvis du trenger en ny lenke.

### Installere på nytt

Disse stegene gjelder en ny installasjon. Ikke importer skjemaet eller kjør migreringer
på nytt i en database som allerede fungerer.

1. Legg mappen `is-115-ticketsystem` i XAMPPs `htdocs`-mappe.
2. Kontroller opplastingsgrensene i `php.ini` og `my.cnf` (se
   [Teknologi og krav](#teknologi-og-krav)), og start deretter Apache og MySQL.
3. Kjør `composer install` i prosjektmappen. For Windows, last ned direkte her: `https://getcomposer.org/download/`. 
4. PHP har en ZIP extension DLL, men er deaktivert i `php.ini`. For å aktivere det, åpne filen i en tekstredigeringsverktøy og finn denne linjen:

  ```sh
  C:\xampp\php\php.ini
  ;extension=zip
  ```
Fjern semikolon, lagre filen og kjør Windows PowerShell fra prosjektmappen, deretter kjør `composer install`.

5. Importer [database/schema.sql](database/schema.sql) i phpMyAdmin. Filen oppretter
   databasen `users` med alle tabeller.
6. Kontroller tilkoblingsverdiene i [database/db_connection.php](database/db_connection.php).
7. Kopier `config/mail.local.example.php` til `config/mail.local.php`.
8. Installer og start Mailpit (Mac med Homebrew: `brew install mailpit`, deretter `mailpit`).
9. Åpne nettsiden og registrer en kundekonto.
10. Opprett en administrator fra terminalen:

   ```sh
   php scripts/create-admin.php support support@example.test
   ```

   Åpne passordlenken i Mailpit, velg passord og logg inn med brukernavnet `support`.
   Skriptet endrer ikke eksisterende kontoer og kan bare kjøres fra terminalen.

Hvis `php` ikke peker til XAMPP på Mac, bruk `/Applications/XAMPP/xamppfiles/bin/php`.

## Konfigurasjon og e-post

| Fil/innstilling | Bruk |
|---|---|
| `database/db_connection.php` | Tilkobling til `localhost`, bruker `root`, tomt passord og databasen `users` |
| `config/mail.php` | Standardverdier for e-post, kan overstyres med miljøvariabler |
| `config/mail.local.php` | Lokale overstyringer. Utelatt fra Git |
| `config/mail.local.example.php` | Eksempeloppsett for Mailpit, uten hemmeligheter |
| `app_url` | Nettsidens adresse, brukt i lenker i e-post |

Lokal e-post går til `127.0.0.1:1025` uten passord eller TLS. Denne modusen tillates
bare mot egen maskin. Avsender er `saklig@example.test`, og supportvarsler går til
`support@example.test`.

**Mailpit er et utviklerverktøy, ikke en del av brukergrensesnittet.** Under lokal
testing havner alle meldinger der, også meldinger adressert til Gmail eller Hotmail.

For ekte utsending må `mode = smtp` settes sammen med vert, port, TLS (`tls` eller `ssl`),
brukernavn, passord og godkjent avsender. `app_url` må da være en adresse mottakeren
kan åpne. Hemmeligheter skal ikke inn i Git.

## Prosjektstruktur

```text
is-115-ticketsystem/
├── index.php                  Kundens forside: skjema for ny sak
├── login.php / logout.php     Inn- og utlogging
├── mine-saker.php             Kundens saksoversikt
├── admin.php                  Supportens oversikt, nøkkeltall og tildeling
├── ticket-detaljer.php        Saksdetaljer, historikk, svar og statusendring
├── vedlegg.php                Tilgangskontrollert nedlasting av vedlegg
├── style.css                  Felles design og responsive oppsett
├── registration/
│   ├── register.php           Registrering av kundekonto
│   ├── forgot-password.php    Be om lenke for nytt passord
│   └── reset-password.php     Velg nytt passord fra lenken
├── includes/
│   ├── bootstrap.php          Oppstart: laster klasser, sesjon og felles objekter
│   ├── functions.php          Små hjelpefunksjoner for sidene
│   ├── header.php             Toppfelt med meny for innloggede sider
│   ├── auth-panel.php         Saklig-panelet på innloggings- og registreringssidene
│   ├── create-ticket.php      Behandling av skjemaet for ny sak
│   ├── password-fields.php    Felles passordfelt
│   ├── ticket-filters.php     Søk, statusfilter og sortering i saksoversiktene
│   └── last-visited-ticket.php  Snarvei til sist besøkte sak
├── src/                       Klassebibliotek (se tabellen under)
├── config/                    E-postinnstillinger
├── database/
│   ├── db_connection.php      Gjenbrukt databasetilkobling
│   ├── schema.sql             Komplett skjema for nye installasjoner
│   └── migrations/            Nummererte endringer for eldre installasjoner
├── scripts/                   Terminalverktøy: opprette admin og teste e-post
├── tests/                     Automatiserte tester
├── docs/arkitektur.md         Utfyllende arkitektur- og sikkerhetsbeskrivelse
└── composer.json / .lock      Avhengigheter (vendor/ er utelatt fra Git)
```

| Klasse | Ansvar |
|---|---|
| `Auth` | Innlogging, utlogging, brukeridentitet og tilgang til saker |
| `UserRepository` | Kontooppslag, registrering og passordtilbakestilling |
| `Sikkerhet` | Sesjoner, CSRF-token, passordregler, tekstkontroll og HTML-escaping |
| `TicketValidator` | Validering av feltene i en ny sak |
| `Vedlegg` | Validering av opplastinger, filnavn og nedlastingsheader |
| `TicketRepository` | Lagring og lesing av saker i MySQL |
| `TicketService` | Saksregler, roller, tildeling, svar og status |
| `TicketList` | Søk, statusfilter og sortering av en allerede tilgangskontrollert saksliste |
| `LastVisitedTicket` | Cookie for sist besøkte sak, knyttet til kontoen |
| `TicketNotifications` | Innhold i saksvarsler og håndtering av e-postfeil |
| `Mailer` | Sending gjennom PHPMailer til Mailpit eller SMTP |

Alle sider laster `includes/bootstrap.php` før HTML. Sidene tar imot skjemaet,
kontrollerer CSRF og overlater resten til klassene. Etter en vellykket endring sendes
brukeren videre med en redirect, så en sideoppdatering ikke sender skjemaet på nytt.

## Database

| Tabell | Innhold |
|---|---|
| `userdata` | Brukernavn, e-post, passordhash og rollen `kunde` eller `admin` |
| `password_resets` | Én aktiv tokenhash per konto, med opprettelses- og utløpstid |
| `tickets` | Kunde, saksfelter, historikk (JSON), vedlegg (binært) og versjonsnummer |

- `customer_id` knytter saken til kontoen, uavhengig av e-postadressen i skjemaet.
- `notification_email` er kontoens adresse og brukes til varsler.
- `version` økes ved hver lagring, slik at en eldre utgave ikke overskriver en nyere.

Nye installasjoner bruker bare `schema.sql`. Eldre installasjoner oppgraderes med
[database/migrations](database/migrations):

1. `001-users.sql` – unike brukernavn/e-postadresser og tabell for passordlenker.
2. `002-tickets.sql` – databaseroller og sakstabellen.
3. `003-cleanup.sql` – fjerner `legacy_key` og en overflødig indeks.

Migreringene er allerede kjørt lokalt.

## Sikkerhet og validering

- **SQL:** alle verdier sendes som prepared statements. Søkekolonner begrenses til en fast liste.
- **Passord:** `password_hash`/`password_verify`, 12–72 byte, samme regler ved registrering og bytte.
- **Roller:** leses fra databasen ved hver forespørsel. Skjema- og sesjonsverdier gir aldri admintilgang.
- **Søk og filter:** søket kjøres bare på saker brukeren allerede har tilgang til. Søketekst
  med ugyldig UTF-8 forkastes og kortes ned til 150 tegn. Ukjente status- og sorteringsverdier
  erstattes med standardvalget.
- **Sist besøkte sak:** `src/last-visited-ticket.php` setter cookien `saklig_last_ticket` etter et vellykket besøk på en sak. Den varer i 30 dager og inneholder et kontomerke og saksnummer, uten navn eller saksinnhold. «Mine saker» og adminoversikten viser en snarvei bare når kontoen stemmer og saken fortsatt er tilgjengelig. Cookien beholdes ved utlogging; et besøk fra en annen konto erstatter den. Nettleseren må tillate cookies.
- **Sesjon:** CSRF-token på alle skjemaer, ny sesjons-ID ved inn- og utlogging, `HttpOnly`- og `SameSite`-cookie.
- **Tilgang:** kunder ser bare egne saker og vedlegg. Ukjente og utilgjengelige saker gir samme 404.
- **Visning:** all tekst escapes før den skrives ut i HTML. Feltlengder, kategorier og statuser valideres på serveren.
- **Passordlenker:** gyldige i 30 minutter, kan brukes én gang og lagres bare som hash.
  Passordbytte logger ut andre økter. Maks én lenke per konto per minutt.
- **Vedlegg:** kontroll av størrelse, faktisk filinnhold (MIME-type) og filendelse.
  Stier og kontrolltegn fjernes fra filnavnet; lange navn forkortes med endelsen intakt.

Vedlegg lastet opp før originalnavn ble lagret, beholder navn som `vedlegg.png`.

## Testing og demonstrasjon

Start MySQL og kjør fra prosjektmappen:

```sh
php tests/users.php
php tests/tickets.php
php tests/mail.php
php tests/attachments.php
php tests/ticket-list.php
php tests/last-visited-ticket.php
```

| Test | Hva den kontrollerer |
|---|---|
| `users.php` | Passordregler, registrering, duplikater, innlogging og engangslenker |
| `tickets.php` | Roller, separate sesjoner, eierskap, historikk, vedlegg og samtidige endringer |
| `mail.php` | Mottakere og innhold i varsler, passordlenker, begrensning og e-postfeil |
| `attachments.php` | Originalnavn, UTF-8, filstier, lengdegrenser og trygge nedlastingsheadere |
| `ticket-list.php` | Søk på navn, emne og saksnummer, statusfilter, sortering, norske tegn, ugyldig input og HTML-escaping i skjemaet |
| `last-visited-ticket.php` | Cookieformat, kontobytte, at bare tilgjengelige saker vises, og HTML-escaping av emnet |

`ticket-list.php` og `last-visited-ticket.php` trenger ikke database. Databasetestene bruker midlertidige tabeller og endrer ikke eksisterende kontoer eller saker.
E-post simuleres, så ingen meldinger sendes. Linjen «saksvarsel kunne ikke sendes» i
`mail.php` er forventet: testen simulerer en SMTP-feil med vilje.

E-postoppsettet kan kontrolleres separat:

```sh
php scripts/test-mail.php --check            # kontrollerer innstillingene
php scripts/test-mail.php test@example.test  # sender en testmelding til Mailpit
```

**Manuell demonstrasjon:**

1. Registrer en kunde og logg inn.
2. Opprett en sak med vedlegg og se bekreftelsen under **Mine saker**.
3. Logg inn som support i en annen nettleser, ta saken og skriv et svar.
4. Oppdater kundens side, les svaret og last ned vedlegget.
5. Se varslene i Mailpit.
6. Logg ut, bruk **Glemt passord**, åpne lenken i Mailpit og logg inn med det nye passordet.

## Avgrensninger

E-post leveres bare lokalt. Varslene inneholder saksnummer, status og lenke, men ikke
meldingstekst eller vedlegg. Mislykkede varsler logges, men sendes ikke på nytt automatisk.

Ved offentlig drift trengs blant annet HTTPS, begrensning av innloggingsforsøk,
lagringskvoter, sikkerhetskopiering og rutiner for sletting av persondata.
Kontroll av filtype erstatter ikke virusskanning.
