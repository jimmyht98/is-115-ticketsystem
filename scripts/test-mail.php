<?php
// Terminalverktøy for å kontrollere e-postoppsettet (--check) eller sende en testmelding.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../src/mailer.php';
try {
    $mailer = new \Saklig\Mailer();
    $mailer->assertConfigured();
    if (($argv[1] ?? '') === '--check') {
        echo "E-postinnstillingene er utfylt. SMTP-tilkobling og levering er ikke testet.\n";
        exit;
    }
    $recipient = $argv[1] ?? '';
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Bruk: php scripts/test-mail.php --check eller php scripts/test-mail.php mottaker@example.com');
    }
    $mailer->send($recipient, 'Test av e-post fra Saklig', "Dette er en test av e-postoppsettet.\n\nInnlogging: " . $mailer->url('login.php'));
    echo "SMTP-serveren tok imot testmeldingen. Kontroller mottakerens innboks og søppelpost.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Testen feilet. Kontroller config/mail.local.php, SMTP-tilgang og mottakeradresse. Ingen hemmeligheter vises.\n");
    exit(1);
}
