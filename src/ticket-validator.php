<?php
namespace Saklig;

/** Samler skjemareglene slik at alle innganger bruker samme validering */
final class TicketValidator
{
    /** Returnerer en liste med feilmeldinger; tom liste betyr at feltene er gyldige. */
    public static function validate(array $values, array $categories): array
    {
        $errors = [];
        // Også direkte klassekall kan inneholde manglende felt eller matriser
        foreach (['navn', 'epost', 'kategori', 'emne', 'beskrivelse'] as $key) {
            $values[$key] = is_string($values[$key] ?? null) ? $values[$key] : '';
        }

        if (!Sikkerhet::validText($values['navn'], 2, 100)) {
            $errors[] = 'Navn må inneholde mellom 2 og 100 tegn.';
        }

        if (!Sikkerhet::validText($values['epost'], 3, 254) || !filter_var($values['epost'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Skriv en gyldig e-postadresse.';
        }

        if (!array_key_exists($values['kategori'], $categories)) {
            $errors[] = 'Velg en gyldig kategori.';
        }

        if (!Sikkerhet::validText($values['emne'], 3, 150)) {
            $errors[] = 'Emne må inneholde mellom 3 og 150 tegn.';
        }

        if (!Sikkerhet::validText($values['beskrivelse'], 10, 5000)) {
            $errors[] = 'Beskrivelse må inneholde mellom 10 og 5000 tegn.';
        }

        return $errors;
    }

}
