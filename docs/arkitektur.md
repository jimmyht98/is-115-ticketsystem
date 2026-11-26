# Arkitektur

## Fra forespørsel til lagring

PHP-sidene laster `includes/bootstrap.php` før HTML. Oppstarten laster klassene,
starter sesjonen og oppretter `Auth`, `TicketRepository` og `TicketService`.
Sesjonen inneholder innloggingsidentitet, CSRF-token og midlertidige meldinger.
Brukere og saker lagres bare i MySQL.

Sidene leser POST-felt, kontrollerer CSRF og sender data videre til klassene.
Etter vellykket endring brukes HTTP 303-redirect for å unngå ny innsending ved
oppdatering. Ved visning brukes `escape()` for tekst fra brukere og database.

## Klasseansvar

| Klasse | Ansvar |
|---|---|
| `Auth` | Inn-/utlogging, identitet, databaserolle og lesetilgang til saker |
| `UserRepository` | Kontooppslag, registrering og engangslenker for passordbytte |
| `Sikkerhet` | Sesjonsinnstillinger, CSRF, passordregler, UTF-8/lengde og escaping |
| `TicketValidator` | Feltregler for nye saker |
| `Vedlegg` | Kontroll av ekte opplasting, størrelse, MIME-type og filendelse |
| `TicketService` | Rolle- og eierskapskontroll, oppretting, tildeling, svar og status |
| `TicketRepository` | Parameteriserte MySQL-spørringer og versjonskontroll for saker |
| `TicketNotifications` | Meldinger til kunde/support, uten å avbryte lagring ved e-postfeil |
| `Mailer` | PHPMailer, lokal testinnboks eller SMTP med TLS |

`TicketService` får repository, autentisering og valgfri varslingsklasse gjennom
konstruktøren. `UserRepository` og `TicketNotifications` kan få en e-postsender,
slik at tester kan kontrollere utsending uten å sende ekte meldinger.

## Tabeller

- `userdata`: Brukernavn og e-post er unike. Passord lagres med `password_hash`.
  Rollen er `kunde` som standard; administrator opprettes fra terminalen.
- `password_resets`: Én aktiv tokenhash per konto, med opprettelses- og utløpstid.
  Passordoppdatering og sletting av token skjer i én transaksjon med radlås.
- `tickets`: Fremmednøkkel til kunden, saksfelter, JSON-historikk, binært vedlegg
  og et versjonsnummer. Lister henter ikke selve vedleggsinnholdet.

Ved oppdatering må sakens versjon fremdeles stemme. Hvis en annen administrator
har lagret i mellomtiden, avvises endringen med beskjed om å laste siden på nytt.
Svar og status lagres sammen, så historikken ikke delvis overskrives.

## Sikkerhet og tilgang

Roller leses fra databasen. Innsendte rollefelt eller verdier i sesjonen gir ikke
admintilgang. Kunden ser kun egne saker, mens admin ser alle. Saksdetaljer og
vedlegg bruker samme tilgangskontroll; ukjente/utilgjengelige saker gir 404.

Alle endringsskjemaer bruker POST og CSRF-kontroll. Ny sesjons-ID opprettes ved
inn-/utlogging. Passordversjonen sjekkes mot databasen for å ugyldiggjøre gamle
sesjoner etter passordbytte. Passord trimmes ikke; samme validering brukes ved
registrering og passordbytte.

Vedlegg begrenses til PDF/JPG/PNG på 6 MB, med kontroll av både MIME-type og endelse.
Originalnavnet bevares som metadata, med stier og kontrolltegn fjernet. Navn over
100 tegn forkortes med filendelsen intakt. UTF-8-navn sendes i `filename*` ved nedlasting.
Vedlegg lagres i databasen og leveres kun gjennom autentisert nedlasting, uten offentlig
filsti. MIME-kontroll er ikke virusskanning.

E-postlenker bygger på konfigurert `app_url`, aldri på en innsendt Host-header.
Bare hashen av reset-tokenet lagres. Kjente og ukjente e-postadresser får samme
svar ved glemt passord. Saksvarsler går til kontoadressen, ikke kontaktfeltet.

Se [README](../README.md) for installasjon, testkommandoer og gjenværende avgrensninger.
