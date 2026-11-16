<?php
// Tester roller, tilgang, historikk, vedlegg og samtidige endringer på tvers av sesjoner.
require __DIR__ . '/bootstrap.php';
$users = new \Saklig\UserRepository();
$users->register('customer_a', 'a@example.test', 'CustomerTest123!');
$users->register('customer_b', 'b@example.test', 'CustomerTest123!');
$users->register('test_admin', 'admin@example.test', 'AdminTest123!');
$db->query("UPDATE userdata SET role='admin' WHERE username='test_admin'");
$auth = new \Saklig\Auth();
check(!$auth->login('admin', 'Admin123!'), 'Demokonto skal ikke fungere');
check($auth->login('customer_a', 'CustomerTest123!'), 'Kunde kan logge inn');
check($auth->user()['role'] === 'kunde', 'Registrering gir kunderolle');
$customerId = $auth->user()['id'];
$repository = new \Saklig\TicketRepository();
$ticket = ['customer_id' => $customerId, 'customer' => 'Test A', 'email' => 'a@example.test', 'notification_email' => 'a@example.test', 'subject' => 'Test av varig lagring', 'category' => 'Generelt', 'priority' => 'Normal', 'owner' => '', 'status' => 'Åpen', 'history' => [['author' => 'Test A', 'text' => 'Beskrivelse med æøå', 'type' => 'message', 'time' => '2026-11-16 12:00']], 'attachment' => ['name' => 'Kvittering – blå skjerm.pdf', 'mime' => 'application/pdf', 'data' => "%PDF-1.4\n\0binary\xff"]];
$id = $repository->insert($ticket);
check($repository->find($id)['attachment']['name'] === $ticket['attachment']['name'], 'Originalt filnavn bevares i databasen');
$_SESSION = []; // En annen nettlesersesjon har fortsatt tilgang til samme database.
check($auth->login('test_admin', 'AdminTest123!'), 'Separat admin kan logge inn');
$service = new \Saklig\TicketService(new \Saklig\TicketRepository(), $auth);
check(isset($service->visible()[$id]), 'Admin ser kundens sak fra annen sesjon');
check($service->find($id)['attachment']['data'] === $ticket['attachment']['data'], 'Vedleggets binærdata bevares');
$service->assign($id);
$first = $repository->find($id);
$stale = $repository->find($id);
$first['status'] = 'Løst';
$first['history'][] = ['author' => 'test_admin', 'text' => 'Svaret', 'type' => 'reply', 'time' => '2026-11-16 12:05'];
$repository->save($id, $first);
try { $repository->save($id, $stale); throw new RuntimeException('Gammel versjon overskrev saken'); }
catch (DomainException $expected) {}
$_SESSION = [];
check($auth->login('customer_a', 'CustomerTest123!'), 'Kunden kan logge inn igjen');
check($service->find($id)['status'] === 'Løst', 'Kunden ser adminendring');
check(count($service->find($id)['history']) === 3, 'Historikken bevares');
check($service->find($id)['attachment']['data'] === $ticket['attachment']['data'], 'Svar bevarer vedlegg');
try { $service->assign($id); throw new RuntimeException('Kunde fikk admintilgang'); }
catch (DomainException $expected) {}
$auth->logout();
check($auth->login('customer_b', 'CustomerTest123!'), 'Annen kunde');
check($service->find($id) === null && $service->visible() === [], 'Annen kunde ser ikke saken');
// Rolle tas fra databasen på hver forespørsel, aldri fra sesjonsdata eller skjema.
$_SESSION['role'] = 'admin';
check($auth->user()['role'] === 'kunde', 'Sesjonsrolle ignoreres');
echo "OK: roller, separate sesjoner, tilgangskontroll, historikk, binærvedlegg, samtidig endring.\n";
