<?php
// Kundens oversikt over egne saker. TicketService returnerer bare saker som tilhører innlogget konto.
require_once __DIR__ . '/includes/bootstrap.php';
require_role('kunde');
$tickets = $ticketService->visible();
$lastVisitedTicket = \Saklig\LastVisitedTicket::visible($user['id'], $_COOKIE, $tickets);
$totalTickets = count($tickets);
$ticketList = new \Saklig\TicketList($_GET, $statuses);
$tickets = $ticketList->apply($tickets);
$listUrl = 'mine-saker.php';
$notice = flash_notice();
?>

<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mine saker · Saklig</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="container" id="innhold">
    <div class="page-head">
        <div>
            <h1>Mine saker</h1>
            <p>Åpne en sak for å se svar, vedlegg og status.</p>
        </div>
        <a class="button" href="index.php">Opprett ny sak</a>
    </div>
    <?php include __DIR__ . '/includes/last-visited-ticket.php'; ?>
    <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <?php include __DIR__ . '/includes/ticket-filters.php'; ?>
    <div class="table-scroll box">
    <table>
        <caption class="sr-only">Dine innsendte saker</caption>
        <thead>
        <tr>
            <th scope="col">Saks-ID</th>
            <th scope="col">Emne</th>
            <th scope="col">Kategori</th>
            <th scope="col">Opprettet</th>
            <th scope="col">Status</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $id => $ticket): ?>
            <tr>
                <td class="ticket-number">#<?= $id ?></td>
                <td><a href="ticket-detaljer.php?id=<?= $id ?>"><?= escape($ticket['subject']) ?></a></td>
                <td><?= escape($ticket['category']) ?></td>
                <td class="nowrap"><?= escape(date('d.m.Y H:i', strtotime($ticket['history'][0]['time']))) ?></td>
                <td><span class="badge <?= status_class($ticket['status']) ?>"><?= escape($ticket['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php // Tom tilstand: vis veien videre i stedet for en tom tabell. ?>
        <?php if (!$tickets): ?><tr><td colspan="5" class="empty"><?php if ($totalTickets): ?><p>Ingen saker passer til søket eller filteret.</p><a class="button secondary" href="mine-saker.php">Vis alle mine saker</a><?php else: ?><p>Du har ingen saker ennå.</p><a class="button secondary" href="index.php">Opprett din første sak</a><?php endif; ?></td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
</body>
</html>
