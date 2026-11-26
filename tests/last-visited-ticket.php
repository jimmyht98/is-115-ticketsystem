<?php
// Ren test uten database eller nettleserdata. Kjør: php tests/last-visited-ticket.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../src/last-visited-ticket.php';
require __DIR__ . '/../src/sikkerhet.php';
require __DIR__ . '/../includes/functions.php';
use Saklig\LastVisitedTicket;
function checkLast(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$user = 'db:1';
$value = hash('sha256', $user) . ':42';
$cookies = [LastVisitedTicket::COOKIE_NAME => $value];
checkLast(LastVisitedTicket::read($user, $cookies) === 42, 'Les gyldig cookie');
checkLast(LastVisitedTicket::read('db:2', $cookies) === null, 'Kontobytte skjuler snarveien');
foreach ([null, [], '', 'https://example.com', hash('sha256', $user) . ':0', hash('sha256', $user) . ':-1', hash('sha256', $user) . ':' . str_repeat('9', 40)] as $invalid) {
    checkLast(LastVisitedTicket::read($user, [LastVisitedTicket::COOKIE_NAME => $invalid]) === null, 'Avvis ugyldig verdi');
}
checkLast(LastVisitedTicket::read($user, []) === null, 'Manglende cookie');
checkLast(LastVisitedTicket::visible($user, $cookies, []) === null, 'Slettet eller utilgjengelig sak vises ikke');
$tickets = [42 => ['subject' => '<script>alert(1)</script>']];
$lastVisitedTicket = LastVisitedTicket::visible($user, $cookies, $tickets);
checkLast($lastVisitedTicket['id'] === 42, 'Gyldig snarvei');
ob_start();
include __DIR__ . '/../includes/last-visited-ticket.php';
$html = ob_get_clean();
checkLast(str_contains($html, 'ticket-detaljer.php?id=42'), 'Intern lenke med korrekt ID');
checkLast(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'Emnet escapes');
$lastVisitedTicket = null;
ob_start();
include __DIR__ . '/../includes/last-visited-ticket.php';
checkLast(trim(ob_get_clean()) === '', 'Ingen tom snarvei');
echo "OK: cookievalidering, kontobytte, tilgang og HTML-visning.\n";
