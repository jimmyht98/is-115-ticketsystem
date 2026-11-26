<?php
// Viser én sak med detaljer og historikk. Kunden kan lese egne saker; admin kan i tillegg svare og endre status.
require_once __DIR__ . '/includes/bootstrap.php';
require_role();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $ticketService->find((int) $id);
// find() gir null både for ukjente saker og saker brukeren ikke har tilgang til.
if (!$ticket) {
    http_response_code(404);
    $ticket = null;
}
// Husk bare vellykkede sidebesøk, aldri ukjente eller utilgjengelige saker.
if ($ticket && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    \Saklig\LastVisitedTicket::remember($user['id'], (int) $id);
}
$error = '';
$notice = flash_notice();
$reply = '';
$newStatus = $ticket['status'] ?? '';

if ($ticket && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $reply = is_string($_POST['reply'] ?? null) ? trim($_POST['reply']) : '';
    $newStatus = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';

    // Skjemaet vises bare for admin, men rollen kontrolleres også her og i TicketService.
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        $error = 'Bare admin kan svare og endre status.';
    } elseif (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } else {
        try {
            $ticketService->update((int) $id, $reply, $newStatus);
            $_SESSION['notice'] = 'Endringene er lagret.';
            redirect('ticket-detaljer.php?id=' . $id);
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Saksdetaljer · Saklig</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container" id="innhold">
    <a class="back-link" href="<?= $user['role'] === 'admin' ? 'admin.php' : 'mine-saker.php' ?>">← Tilbake til saksoversikten</a>

    <?php if (!$ticket): ?>
        <section class="box">
            <h1>Fant ikke saken</h1>
            <p>Velg en sak fra saksoversikten.</p>
        </section>
    <?php else: ?>
        <div class="ticket-head">
            <div>
                <p class="eyebrow">Sak #<?= $id ?></p>
                <h1><span class="sr-only">Sak #<?= $id ?> – </span><?= escape($ticket['subject']) ?></h1>
            </div>
            <span class="badge <?= status_class($ticket['status']) ?>"><span class="sr-only">Status: </span><?= escape($ticket['status']) ?></span>
        </div>

        <?php if ($error): ?>
            <p class="notice error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <?php if ($notice): ?>
            <p class="notice" role="status"><?= escape($notice) ?></p>
        <?php endif; ?>

        <section class="box">
            <h2>Om saken</h2>
            <dl class="ticket-info">
                <div><dt>Kunde</dt><dd><?= escape($ticket['customer']) ?></dd></div>
                <div><dt>E-post</dt><dd><?= escape($ticket['email']) ?></dd></div>
                <div><dt>Kategori</dt><dd><?= escape($ticket['category']) ?></dd></div>
                <div><dt>Prioritet</dt><dd<?= $ticket['priority'] === 'Høy' ? ' class="high"' : '' ?>><?= escape($ticket['priority']) ?></dd></div>
                <div><dt>Ansvarlig</dt><dd><?= escape($ticket['owner'] ?: 'Ikke tildelt') ?></dd></div>
                <div><dt>Status</dt><dd><span class="badge <?= status_class($ticket['status']) ?>"><?= escape($ticket['status']) ?></span></dd></div>
                <?php if (!empty($ticket['attachment'])): ?>
                    <div><dt>Vedlegg</dt><dd><a href="vedlegg.php?id=<?= $id ?>">Last ned <?= escape($ticket['attachment']['name']) ?></a></dd></div>
                <?php endif; ?>
            </dl>
        </section>

        <section class="box">
            <h2>Meldinger og historikk</h2>
            <?php // Kundemeldinger til venstre, svar fra support til høyre og hendelser (tildeling, statusendring) midtstilt. ?>
            <ol class="messages">
            <?php foreach ($ticket['history'] as $entry): ?>
                <li class="message <?= ['reply' => 'staff', 'event' => 'event'][$entry['type'] ?? ''] ?? '' ?>">
                    <p class="message-heading">
                        <strong><?= escape($entry['author']) ?></strong>
                        <span><?= escape(date('d.m.Y H:i', strtotime($entry['time']))) ?></span>
                    </p>
                    <p><?= nl2br(escape($entry['text'])) ?></p>
                </li>
            <?php endforeach; ?>
            </ol>
        </section>

        <?php if ($user['role'] === 'admin'): ?>
        <section class="box form-box">
            <h2>Svar eller endre status</h2>
            <form method="post" action="ticket-detaljer.php?id=<?= $id ?>">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">

                <label for="reply">Nytt svar</label>
                <textarea id="reply" name="reply" rows="5" maxlength="5000" placeholder="Skriv et svar til kunden"><?= escape($reply) ?></textarea>

                <label for="status">Status</label>
                <select id="status" name="status">
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= escape($status) ?>" <?= $newStatus === $status ? 'selected' : '' ?>>
                        <?= escape($status) ?>
                    </option>
                <?php endforeach; ?>
                </select>

                <button type="submit">Lagre</button>
            </form>
        </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
