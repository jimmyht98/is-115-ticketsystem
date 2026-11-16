<?php
// Tilgangskontrollert nedlasting. Vedlegget hentes gjennom TicketService::find(),
// så samme tilgangsregler gjelder som for selve saken.
require_once __DIR__ . '/includes/bootstrap.php';
require_role();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $ticketService->find((int) $id);
if (!$ticket || empty($ticket['attachment'])) {
    http_response_code(404);
    exit('Fant ikke vedlegget.');
}
$attachment = $ticket['attachment'];
// nosniff hindrer at nettleseren tolker filen som en annen type; no-store hindrer mellomlagring av private filer.
header('Content-Type: ' . $attachment['mime']);
header('Content-Disposition: ' . \Saklig\Vedlegg::contentDisposition($attachment['name']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($attachment['data']));
echo $attachment['data'];
