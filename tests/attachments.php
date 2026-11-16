<?php
// Tester filnavnbehandling og nedlastingsheader for vedlegg. Trenger ikke database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/vedlegg.php';
use Saklig\Vedlegg;
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$name = 'Skjermbilde – blå skjerm 🖥️.png';
check(Vedlegg::filename($name) === $name, 'Norske tegn og emoji bevares');
check(Vedlegg::filename('C:\\fakepath\\Bilde.PNG') === 'Bilde.PNG', 'Windows-sti fjernes');
check(Vedlegg::filename('../../Bilde.png') === 'Bilde.png', 'Unix-sti fjernes');
check(Vedlegg::filename("Bilde\r\n.png") === 'Bilde.png', 'Linjeskift fjernes');
check(Vedlegg::filename("Bilde\u{202E}.png") === 'Bilde.png', 'Retningskontroll fjernes');
$long = Vedlegg::filename(str_repeat('æ', 110) . '.jpeg');
check(mb_strlen($long) === 100 && str_ends_with($long, '.jpeg'), 'Lange navn forkortes med endelsen intakt');
$header = Vedlegg::contentDisposition($name);
check(str_contains($header, "filename*=UTF-8''" . rawurlencode($name)), 'UTF-8-navn i nedlastingen');
$header = Vedlegg::contentDisposition("bilde\";test\r\n.png");
check(!str_contains($header, "\r") && !str_contains($header, "\n"), 'Header kan ikke injiseres');
check(str_contains($header, 'filename="bilde__test.png";'), 'ASCII-reserve escaper spesialtegn');
echo "OK: filnavn, stier, lengde, UTF-8 og trygge nedlastingsheadere.\n";
