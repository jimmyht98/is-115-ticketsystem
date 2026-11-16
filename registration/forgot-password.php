<?php
// Ber om lenke for nytt passord. Lenken sendes på e-post (lokalt til Mailpit).
require_once __DIR__ . '/../includes/bootstrap.php';
$navPrefix = '../';
$error = '';
$notice = flash_notice();
$email = post_text('email');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } elseif (strlen($email) > 45 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Skriv inn en gyldig e-postadresse på maks. 45 tegn.';
    } else {
        try {
            (new \Saklig\UserRepository())->requestReset($email);
            // Samme svar uansett om adressen finnes, så skjemaet ikke kan brukes til å finne kontoer.
            $_SESSION['notice'] = 'Hvis e-postadressen tilhører en registrert konto, får du en lenke for å velge nytt passord. Sjekk også søppelpost. Lenken er gyldig i 30 minutter.';
            redirect('forgot-password.php');
        } catch (\RuntimeException $exception) {
            $error = 'Passordtilbakestilling er midlertidig utilgjengelig. Kontakt support eller prøv igjen senere.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Glemt passord · Saklig</title><link rel="stylesheet" href="../style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>"></head>
<body class="auth-page">
<?php include __DIR__ . '/../includes/auth-panel.php'; ?>
<main class="container auth" id="innhold"><section class="box form-box">
    <h1>Glemt passord?</h1>
    <p class="lead">Skriv inn e-postadressen du registrerte deg med, så sender vi deg en lenke for å velge nytt passord.</p>
    <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <form method="post" action="forgot-password.php">
        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
        <label for="email">E-postadresse</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="45" value="<?= escape($email) ?>">
        <button type="submit">Send tilbakestillingslenke</button>
    </form>
    <p class="auth-links"><a href="../login.php">Tilbake til innlogging</a></p>
</section></main>
</body></html>
