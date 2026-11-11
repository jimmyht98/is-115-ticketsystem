<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('kunde');
$tickets = $ticketService->visible();
krsort($tickets);
$notice = flash_notice();
?>

<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mine saker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="container">
    <h1>Mine saker</h1>
    <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <p>Åpne en sak for å se svar, vedlegg og status. <a href="index.php">Opprett ny sak</a></p>
    <div class="table-scroll box">
    <table>
        <caption class="sr-only">Dine innsendte saker</caption>
        <thead>
        <tr>
            <th>Saks ID</th>
            <th>Emne</th>
            <th>Kategori</th>
            <th>Dato</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $id => $ticket): ?>
            <tr>
                <td>#<?= $id ?></td>
                <td><a href="ticket-detaljer.php?id=<?= $id ?>"><?= escape($ticket['subject']) ?></a></td>
                <td><?= escape($ticket['category']) ?></td>
                <td><?= escape($ticket['history'][0]['time']) ?></td>
                <td><span class="badge <?= status_class($ticket['status']) ?>"><?= escape($ticket['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$tickets): ?><tr><td colspan="5">Du har ingen saker ennå.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
</body>
</html>
