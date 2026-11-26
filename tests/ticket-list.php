<?php
// Ren listetest uten database, e-post eller endringer i eksisterende saker.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../src/ticket-list.php';
set_error_handler(static function ($level, $message, $file, $line) { throw new ErrorException($message, 0, $level, $file, $line); });
function expectList(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$statuses = ['Åpen', 'Under behandling', 'Løst'];
$tickets = [
    12 => ['customer' => 'Åse Hansen', 'subject' => 'Faktura', 'status' => 'Åpen'],
    2 => ['customer' => 'Jimmy Trinh', 'subject' => 'Feil ved innlogging', 'status' => 'Løst'],
    3 => ['customer' => 'Jimmy Trinh', 'subject' => 'Faktura', 'status' => 'Åpen'],
    4 => ['customer' => 'Øyvind', 'subject' => 'Hjelp', 'status' => 'Åpen'],
    5 => ['customer' => 'Ægir', 'subject' => 'Annet', 'status' => 'Åpen'],
];
$search = static fn(array $input, ?array $rows = null): array => (new \Saklig\TicketList($input, $statuses))->apply($rows ?? $tickets);
expectList(array_keys($search([])) === [12, 5, 4, 3, 2], 'Numerisk synkende rekkefølge');
expectList(array_keys($search(['sort' => 'id_asc'])) === [2, 3, 4, 5, 12], 'Numerisk stigende rekkefølge');
expectList(array_keys($search(['q' => ' JIMMY '])) === [3, 2], 'Delvis navn, trimming og store bokstaver');
expectList(array_keys($search(['q' => 'jimmy', 'status' => 'Løst'])) === [2], 'Navn og status kombineres');
expectList(array_keys($search(['q' => 'ÅSE'])) === [12], 'Norske bokstaver i søk');
expectList(array_keys($search(['q' => '#2'])) === [2], 'Saksnummer bevarer ID og treffer ikke 12');
expectList(array_keys($search(['q' => 'innlogging'])) === [2], 'Emnesøk');
expectList(array_keys($search(['sort' => 'customer_asc'])) === [3, 2, 5, 4, 12], 'Norsk navnesortering og stabil rekkefølge ved likt navn');
expectList(array_keys($search(['sort' => 'customer_desc'])) === [12, 4, 5, 3, 2], 'Synkende navnesortering');
expectList($search(['q' => 'ingen treff']) === [], 'Ingen treff');
expectList($search([], []) === [], 'Tom liste');
expectList($search(['q' => 'Jimmy'], [12 => $tickets[12]]) === [], 'Søket legger aldri til saker utenfor tilgangskontrollert liste');
expectList($search(['q' => [], 'status' => [], 'sort' => []]) === $search([]), 'Manipulerte arrays');
expectList($search(['q' => "\xff", 'status' => 'ukjent', 'sort' => 'ukjent']) === $search([]), 'Ugyldig UTF-8 og ukjente valg');
$list = new \Saklig\TicketList(['q' => 'Åse & Jimmy', 'status' => 'Åpen', 'sort' => 'id_asc'], $statuses);
parse_str($list->queryString(), $restored);
expectList($restored === ['q' => 'Åse & Jimmy', 'status' => 'Åpen', 'sort' => 'id_asc'], 'Filter beholdes i redirect');
echo "OK: søk, statusfilter, sortering, norske tegn, ID-er og ugyldige parametre.\n";

// Kontroller også den delte HTML-malen uten å starte database eller innlogging.
require __DIR__ . '/../src/sikkerhet.php';
require __DIR__ . '/../includes/functions.php';
$ticketList = new \Saklig\TicketList(['q' => '<script>alert(1)</script>', 'status' => 'Løst'], $statuses);
$listUrl = 'mine-saker.php';
$totalTickets = count($tickets);
$tickets = $ticketList->apply($tickets);
ob_start();
include __DIR__ . '/../includes/ticket-filters.php';
$html = ob_get_clean();
expectList(strpos($html, '<script>') === false && strpos($html, '&lt;script&gt;') !== false, 'Søket escapes i HTML');
expectList(strpos($html, 'value="Løst" selected') !== false, 'Valgt status beholdes i skjemaet');
expectList(strpos($html, '<strong>0</strong> av 5 saker') !== false, 'Treffantallet vises');
echo "OK: felles filterskjema, HTML-escaping og treffantall.\n";
