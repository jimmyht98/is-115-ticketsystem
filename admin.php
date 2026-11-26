<?php
// Supportens oversikt over alle saker, med nøkkeltall og knapp for å ta en ledig sak.
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$ticketList = new \Saklig\TicketList($_GET, $statuses);
$listUrl = 'admin.php';
$error = '';
$notice = flash_notice();

// Håndter innsending av skjema for å ta en sak
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var(post_text('ticket_id'), FILTER_VALIDATE_INT);
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } else {
        try {
            $ticketService->assign((int) $id);
            $_SESSION['notice'] = 'Du har tatt sak #' . $id . '.';
            redirect('admin.php?' . $ticketList->queryString());
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        }
    }
}
$tickets = $ticketService->visible();
$lastVisitedTicket = \Saklig\LastVisitedTicket::visible($user['id'], $_COOKIE, $tickets);
// Nøkkeltall øverst gir behandleren rask oversikt over hva som krever handling.
$counts = array_count_values(array_column($tickets, 'status'));
$unassigned = count(array_filter($tickets, static fn(array $ticket): bool => $ticket['owner'] === '' && $ticket['status'] !== 'Løst'));
// Nøkkeltallene gjelder alle tilgjengelige saker; treffantallet gjelder det valgte filteret.
$totalTickets = count($tickets);
$tickets = $ticketList->apply($tickets);
?>

<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin · Saklig</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container" id="innhold">
    <div class="page-head">
        <div>
            <p class="eyebrow">Saklig support</p>
            <h1>Admin – alle saker</h1>
            <p>En enkel oversikt for supportbehandlere.</p>
        </div>
    </div>
    <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php include __DIR__ . '/includes/last-visited-ticket.php'; ?>
    <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <ul class="stats" aria-label="Nøkkeltall">
        <li class="<?= $unassigned ? 'attention' : '' ?>"><span class="value"><?= $unassigned ?></span><span class="label">Venter på behandler</span></li>
        <li><span class="value"><?= $counts['Åpen'] ?? 0 ?></span><span class="label">Åpne</span></li>
        <li><span class="value"><?= $counts['Under behandling'] ?? 0 ?></span><span class="label">Under behandling</span></li>
        <li><span class="value"><?= $counts['Løst'] ?? 0 ?></span><span class="label">Løst</span></li>
    </ul>
    <section>
        <h2>Saksoversikt</h2>
        <?php include __DIR__ . '/includes/ticket-filters.php'; ?>
        <div class="table-scroll box">
            <table>
                <caption class="sr-only">Alle saker med kunde, prioritet, status, ansvarlig og handlinger</caption>
                <thead>
                    <tr>
                        <th scope="col">Sak / kunde</th>
                        <th scope="col">Prioritet</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ansvarlig</th>
                        <th scope="col">Handlinger</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tickets as $id => $ticket): ?>
                    <tr>
                        <td>
                            <a class="subject" href="ticket-detaljer.php?id=<?= $id ?>">
                                <span class="ticket-number">#<?= $id ?></span>
                                <?= escape($ticket['subject']) ?>
                            </a>
                            <span class="customer"><?= escape($ticket['customer']) ?></span>
                        </td>
                        <td>
                            <span class="priority <?= $ticket['priority'] === 'Høy' ? 'high' : '' ?>">
                                <?= escape($ticket['priority']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= status_class($ticket['status']) ?>">
                                <?= escape($ticket['status']) ?>
                            </span>
                        </td>
                        <td<?= $ticket['owner'] === '' ? ' class="unassigned"' : '' ?>><?= escape($ticket['owner'] ?: 'Ikke tildelt') ?></td>
                        <td>
                            <div class="actions">
                                <a class="button secondary" href="ticket-detaljer.php?id=<?= $id ?>">Åpne sak</a>
                                <?php // «Ta saken» vises bare for saker uten ansvarlig. TicketService kontrollerer det samme på serveren. ?>
                                <?php if ($ticket['owner'] === ''): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="ticket_id" value="<?= $id ?>">
                                        <button type="submit">Ta saken</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($tickets)): ?>
                    <tr><td colspan="5" class="empty"><?php if ($totalTickets): ?>Ingen saker passer til søket eller filteret. <a href="admin.php">Vis alle saker</a><?php else: ?>Ingen saker å vise ennå.<?php endif; ?></td></tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
