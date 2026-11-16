<?php
namespace Saklig;

/** Felles klasse for sikkerhetsmekanismer. Tilgang til den enkelte saken håndteres separat */
final class Sikkerhet
{
    /** Starter sesjonen med sikre cookie-innstillinger og oppretter CSRF-token. */
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'use_strict_mode' => true,
                'use_only_cookies' => true,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    /** Sammenligner tokenet fra skjemaet med sesjonens token i konstant tid. */
    public static function validToken(mixed $token): bool
    {
        // Token må være tekst: manipulerte skjema-arrays skal avvises uten TypeError
        return is_string($token) && isset($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }

    /** Kontrollerer at tekst er gyldig UTF-8 og har lengde mellom $min og $max tegn. */
    public static function validText(string $text, int $min, int $max): bool
    {
        // Tekst må være UTF-8 og ha riktig lengde. Bruk mb_*-funksjoner for å unngå problemer med multibyte-tegn
        return mb_check_encoding($text, 'UTF-8')
            && mb_strlen($text, 'UTF-8') >= $min && mb_strlen($text, 'UTF-8') <= $max;
    }

    /** Felles passordregler. Returnerer en feilmelding, eller tom tekst hvis passordet er gyldig. */
    public static function passwordError(string $password, string $confirmation): string
    {
        // Bcrypt har en grense på 72 byte. Passord skal aldri trimmes.
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            return 'Passordet må være mellom 12 og 72 byte. Norske tegn kan bruke flere byte.';
        }
        return $password === $confirmation ? '' : 'Passordene er ikke like.';
    }

    /** Gjør tekst trygg å skrive ut i HTML. */
    public static function escape(string $value): string
    {
        // Escape ved visning, ikke lagring, så rå tekst bevares uten dobbel escaping
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
