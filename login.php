<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($user) redirect($user['role'] === 'admin' ? 'admin.php' : 'index.php');
$error = '';
$username = post_text('username');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } elseif (!$auth->login($username, $password)) {
        $error = 'Feil brukernavn eller passord.';
    } else {
        $account = $auth->user();
        redirect($account['role'] === 'admin' ? 'admin.php' : 'index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Logg inn · Saklig</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="container">
    <section class="box form-box">
        <h1>Logg inn</h1>
        <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
            <label for="username">Brukernavn</label>
            <input id="username" name="username" autocomplete="username" required maxlength="100" value="<?= escape($username) ?>">
            <label for="password">Passord</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required maxlength="200">
            <button type="submit">Logg inn</button>
        </form>
        <p>Demokontoer: <strong>kunde / Kunde123!</strong> og <strong>admin / Admin123!</strong></p>
        <p>Bytt rolle ved å logge ut og inn igjen i samme nettleser.</p>
    </section>
</main>
</body>
</html>
