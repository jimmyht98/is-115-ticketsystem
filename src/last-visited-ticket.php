<?php
namespace Saklig;

/** Husker én sak i nettleseren i 30 dager. Cookien gir aldri tilgang til saken. */
final class LastVisitedTicket
{
    public const COOKIE_NAME = 'saklig_last_ticket';
    private const LIFETIME = 30 * 24 * 60 * 60;

    /** Kalles før HTML sendes, og først etter at saken er funnet med tilgangskontroll. */
    public static function remember(string $userId, int $ticketId): void
    {
        if ($ticketId < 1) return;
        // Kontomerket hindrer at en annen innlogget bruker får forrige brukers snarvei.
        // Ingen navn, e-post, emne eller vilkårlig URL lagres i cookien.
        $value = hash('sha256', $userId) . ':' . $ticketId;
        $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $path = rtrim($directory, '/.') . '/';
        setcookie(self::COOKIE_NAME, $value, [
            'expires' => time() + self::LIFETIME,
            'path' => $path,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Cookieinnhold er brukerinput. Returner kun en gyldig ID for gjeldende konto. */
    public static function read(string $userId, array $cookies): ?int
    {
        $value = $cookies[self::COOKIE_NAME] ?? null;
        if (!is_string($value) || !preg_match('/^([a-f0-9]{64}):([1-9][0-9]*)$/D', $value, $parts)) {
            return null;
        }
        if (!hash_equals(hash('sha256', $userId), $parts[1])) return null;
        $id = filter_var($parts[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    /** Bruk bare listen fra TicketService::visible(), før søk og filtre anvendes. */
    public static function visible(string $userId, array $cookies, array $visibleTickets): ?array
    {
        $id = self::read($userId, $cookies);
        // Også en manipulert cookie må passere den vanlige tilgangskontrollen.
        if ($id === null || !isset($visibleTickets[$id])) return null;
        return ['id' => $id, 'subject' => $visibleTickets[$id]['subject']];
    }
}
