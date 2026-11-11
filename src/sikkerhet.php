<?php
namespace Saklig;

/** Felles klasse for sikkerhetsmekanismer. Tilgang til den enkelte saken håndteres separat */
final class Sikkerhet
{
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

    public static function validToken(mixed $token): bool
    {
        // Token må være tekst: manipulerte skjema-arrays skal avvises uten TypeError
        return is_string($token) && isset($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }

    public static function validText(string $text, int $min, int $max): bool
    {
        // Tekst må være UTF-8 og ha riktig lengde. Bruk mb_*-funksjoner for å unngå problemer med multibyte-tegn
        return mb_check_encoding($text, 'UTF-8')
            && mb_strlen($text, 'UTF-8') >= $min && mb_strlen($text, 'UTF-8') <= $max;
    }

    public static function escape(string $value): string
    {
        // Escape ved visning, ikke lagring, så rå tekst bevares uten dobbel escaping
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
