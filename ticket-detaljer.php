<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $ticketService->find((int) $id);
if (!$ticket) {
    http_response_code(404);
    $ticket = null;
}
$error = '';
$notice = flash_notice();
$reply = '';
$newStatus = $ticket['status'] ?? '';

if ($ticket && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $reply = is_string($_POST['reply'] ?? null) ? trim($_POST['reply']) : '';
    $newStatus = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        $error = 'Bare admin kan svare og endre status.';
    } elseif (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } else {
        try {
            $ticketService->update((int) $id, $reply, $newStatus);
            $_SESSION['notice'] = 'Endringene er lagret i demoen.';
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
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container">
    <p><a href="<?= $user['role'] === 'admin' ? 'admin.php' : 'mine-saker.php' ?>">← Tilbake til saksoversikten</a></p>

    <?php if (!$ticket): ?>
        <section class="box">
            <h1>Fant ikke saken</h1>
            <p>Velg en sak fra saksoversikten.</p>
        </section>
    <?php else: ?>
        <h1>Sak #<?= $id ?> – <?= escape($ticket['subject']) ?></h1>

        <?php if ($error): ?>
            <p class="notice error" role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <?php if ($notice): ?>
            <p class="notice" role="status"><?= escape($notice) ?></p>
        <?php endif; ?>

        <section class="box">
            <h2>Om saken</h2>
            <dl class="ticket-info">
                <dt>Kunde</dt><dd><?= escape($ticket['customer']) ?></dd>
                <dt>E-post</dt><dd><?= escape($ticket['email']) ?></dd>
                <dt>Kategori</dt><dd><?= escape($ticket['category']) ?></dd>
                <dt>Prioritet</dt><dd><?= escape($ticket['priority']) ?></dd>
                <dt>Ansvarlig</dt><dd><?= escape($ticket['owner'] ?: 'Ikke tildelt') ?></dd>
                <dt>Status</dt><dd><?= escape($ticket['status']) ?></dd>
                <?php if (!empty($ticket['attachment'])): ?>
                    <dt>Vedlegg</dt><dd><a href="vedlegg.php?id=<?= $id ?>">Last ned <?= escape($ticket['attachment']['name']) ?></a></dd>
                <?php endif; ?>
            </dl>
        </section>

        <section class="box">
            <h2>Meldinger og historikk</h2>
            <ol class="messages">
            <?php foreach ($ticket['history'] as $entry): ?>
                <li class="message">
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
