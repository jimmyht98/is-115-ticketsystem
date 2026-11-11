# Saklig – IS-115 Ticketsystem

**Saklig** er en webapplikasjon utviklet i emnet IS-115. Målet er å skape et digitalt kundeservicesystem for **Saklig Kundeservice** som forenkler og effektiviserer kommunikasjonen mellom kunder og supportavdelingen. 

Systemet lar kunder sende inn henvendelser og følge sine saker, mens supportagenter og administratorer får et ryddig verktøy for å prioritere, behandle og besvare sakene.

## Prosjektdeltaker

* Jimmy

---

## Målgrupper og brukerroller

1. **Kunde (Sluttbruker):** Trenger en enkel måte å rapportere problemer eller stille spørsmål på, samt oversikt over sine egne saker.
2. **Administrator / Supportagent:** Trenger et internt dashbord for å administrere innkomne henvendelser, endre status og besvare saker.

---

## Sprint 3: Filstruktur, include-filer og klassebibliotek

Prosjektet er nå i **Sprint 3**. Sprint 1 etablerte sidene og navigasjonen, og Sprint 2 koblet skjemaene til PHP-behandling, validering og midlertidig lagring på serveren. Sprint 3 organiserer denne funksjonaliteten i et klassebibliotek med felles include-filer, forklarende kodekommentarer og dokumenterte sikkerhetsvurderinger.

### Implementert i Sprint 3

* **Klassebibliotek:** `auth`, `sikkerhet`, `ticket-validator`, `vedlegg`, `ticket-repository` og `ticket-service` fordeler ansvaret for innlogging, sikkerhet, validering, vedlegg, lagring og saksbehandling.
* **Felles include-filer:** `includes/bootstrap.php` laster klassene og starter sesjonen. Visningshjelpere og navigasjon er samlet i egne PHP-filer.
* **Bruk av klassene:** De eksisterende sidene bruker biblioteket. `create-ticket.php` viser hvordan et behandlingsskript kontrollerer rolle og CSRF før det bruker saksbehandlingsklassen.
* **Dokumentasjon:** [Arkitekturdokumentet](docs/arkitektur.md) beskriver filstruktur, klasseansvar, sikkerhetsvurderinger og videre plan. Kodekommentarer forklarer viktige valg og kontroller.
* **Feilretting og tester:** Sakslisten initialiseres for nye sesjoner, og tilgangskontrollen håndterer saksdata korrekt. Automatiske tester dekker klassebiblioteket og HTTP-flyten.

### Hva demoen viser

* **Innlogging (`login.php` / `logout.php`):** To demokontoer med hashede passord og serverstyrte roller. Utlogging skjer med POST og CSRF-kontroll.
* **Startside (`index.php` / `create-ticket.php`):** Kunden oppretter saker. PHP validerer navn (2–100 tegn), e-post (gyldig adresse, maks. 254 tegn), kategori (tillatt verdi), emne (3–150 tegn) og beskrivelse (10–5000 tegn). Feltverdier beholdes ved feil.
* **Mine saker (`mine-saker.php`):** Viser kun saker knyttet til innlogget kundes konto. Kontaktfeltene i skjemaet bestemmer ikke eierskap.
* **Adminoversikt (`admin.php`):** Admin ser alle saker og kan ta en ledig sak. Saks-ID, CSRF-token og eksisterende tildeling kontrolleres før lagring.
* **Saksdetaljer (`ticket-detaljer.php`):** Kunden kan lese egne saker. Bare admin kan svare og endre status. Status må være tillatt, svar kan være maks. 5000 tegn, og innsending må inneholde et svar eller en statusendring.
* **Vedlegg (`vedlegg.php`):** Valgfri PDF, JPG eller PNG på maks. 2 MB. PHP kontrollerer opplastingsfeil, faktisk størrelse, MIME-type og filendelse. Vedlegg lagres som binærdata i serverens sesjon og lastes ned etter tilgangskontroll, med et generert filnavn.
* **Felles sikkerhet:** CSRF-kontroll på alle endringsskjemaer, HTML-escaping ved visning, ny sesjons-ID ved inn-/utlogging og videresending etter vellykket lagring for å unngå ny innsending ved oppdatering.

### Avgrensninger i Sprint 3

* Ingen database er tilkoblet. Saker, historikk og vedlegg lagres midlertidig i `$_SESSION` på serveren og kan forsvinne når sesjonen utløper eller ryddes.
* For å demonstrere samhandling må kunde og admin bruke **samme nettlesersesjon** og bytte konto via utlogging/innlogging. Sakene beholdes ved utlogging i denne demoen. Separate nettlesere deler ikke saker.
* Kontoene er faste demokontoer med offentlig dokumenterte passord. Registrering, passordgjenoppretting og produksjonsklar kontohåndtering inngår ikke.
* PHP-utvidelsene `mbstring` og `fileinfo` må være aktivert. `upload_max_filesize` må være minst `2M`, og `post_max_size` må være større enn filen pluss resten av skjemaet, for eksempel `8M`.

---

## Slik kjøres prosjektet lokalt

1. Start **Apache** i XAMPP.
2. Legg prosjektmappen inn i XAMPP sin `htdocs`-mappe.
3. Åpne `http://localhost/is-115-ticketsystem/` i nettleseren.
4. Logg inn med en av demokontoene:

| Rolle | Brukernavn | Passord |
|---|---|---|
| Kunde | `kunde` | `Kunde123!` |
| Admin | `admin` | `Admin123!` |

5. Opprett en sak som kunde. Logg ut og inn som admin i samme nettleser, ta saken og legg til et svar eller en ny status. Bytt tilbake til kunde for å se oppdateringen under «Mine saker».

---

## Prosjektstruktur og klassebibliotek

Se [strukturplan og sikkerhetsvurderinger](docs/arkitektur.md) for filoversikt,
klasseansvar, brukseksempel og videre plan.

* `src/` – Klasser for autentisering, sikkerhet, feltvalidering, vedlegg, lagring og saksbehandling.
* `includes/` – Felles oppstart, visningshjelpere og PHP-navigasjon.
* `config/users.php` – Eksisterende demokontoer med passordhasher.
* PHP-sidene i roten – Skjemaer, HTTP-kontroller og visninger som bruker klassene.
* `tickets.php` – Kompatibel include til den nye oppstarten.
* `tests/classes.php` / `tests/http_flow.py` – Tester av klassebiblioteket og HTTP-flyten.

---

## Teknologi

* HTML5 / CSS
* PHP
* XAMPP (Apache)
* Git og GitHub

---

## Planlagt videre arbeid

* **Databaseintegrasjon:** Opprette MySQL-database og lagre saker, brukere og meldinger permanent.
* **Brukerhåndtering:** Erstatte faste demokontoer med databasebaserte kontoer og full kontohåndtering.
* **Filbehandling:** Flytte vedlegg fra sesjoner til varig lagring utenfor offentlig webmappe.
* **UI/UX-forbedringer:** Gjøre grensesnittet mer brukervennlig og universelt utformet.
