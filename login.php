<?php
// Innlogging med brukernavn og passord. Brukeren sendes til startsiden for sin rolle.
require_once __DIR__ . '/includes/bootstrap.php';
if ($user) redirect($user['role'] === 'admin' ? 'admin.php' : 'index.php');
$error = '';
$notice = flash_notice();
$username = post_text('username');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = post_string('password');
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } else {
        try {
            if (!$auth->login($username, $password)) {
                // Samme melding for ukjent bruker og feil passord avslører ikke hvilke kontoer som finnes.
                $error = 'Feil brukernavn eller passord.';
            } else {
                $account = $auth->user();
                redirect($account['role'] === 'admin' ? 'admin.php' : 'index.php');
            }
        } catch (mysqli_sql_exception $exception) {
            $error = 'Kunne ikke kontakte databasen. Prøv igjen senere.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Logg inn · Saklig</title><link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"></head>
<body class="auth-page">
<?php // Delt skjerm: Saklig-panelet til venstre, skjemaet til høyre. ?>
<?php include __DIR__ . '/includes/auth-panel.php'; ?>
<main class="container auth" id="innhold">
    <section class="box form-box">
        <h1>Logg inn</h1>
        <p class="lead">Velkommen til Saklig. Logg inn for å sende inn og følge sakene dine.</p>
        <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
            <label for="username">Brukernavn</label>
            <input id="username" name="username" autocomplete="username" required maxlength="100" value="<?= escape($username) ?>">
            <label for="password">Passord</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required maxlength="200">
            <button type="submit">Logg inn</button>
        </form>
        <p class="auth-links">Ny her? <a href="registration/register.php">Registrer deg</a> · <a href="registration/forgot-password.php">Glemt passord?</a></p>
        <p>Bruk din registrerte konto. Support logger inn med sin egen adminkonto.</p>
    </section>
</main>
</body>
</html>
