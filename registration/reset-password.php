<?php
// Velg nytt passord fra lenken i e-posten. Tokenet kontrolleres og slettes i UserRepository::resetPassword().
require_once __DIR__ . '/../includes/bootstrap.php';
// Tokenet står i adressen: no-referrer hindrer at det lekker videre, no-store at siden mellomlagres.
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$navPrefix = '../';
$error = '';
$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_text('token') : (is_string($_GET['token'] ?? null) ? $_GET['token'] : '');
$validFormat = preg_match('/^[a-f0-9]{64}$/D', $token);
if (!$validFormat) $error = 'Lenken er ugyldig. Be om en ny tilbakestillingslenke.';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = post_string('password');
    $confirmation = post_string('password_confirmation');
    $passwordError = \Saklig\Sikkerhet::passwordError($password, $confirmation);
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } elseif ($passwordError !== '') {
        $error = $passwordError;
    } else {
        try {
            if ((new \Saklig\UserRepository())->resetPassword($token, $password)) {
                // Logg ut eventuell aktiv sesjon, så brukeren må logge inn med det nye passordet.
                $auth->logout();
                $_SESSION['notice'] = 'Passordet er endret. Logg inn med det nye passordet.';
                redirect('../login.php');
            }
            $error = 'Lenken er ugyldig eller utløpt. Be om en ny tilbakestillingslenke.';
        } catch (mysqli_sql_exception $exception) {
            $error = 'Passordet kunne ikke endres. Prøv igjen senere.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nytt passord · Saklig</title><link rel="stylesheet" href="../style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>"></head>
<body class="auth-page">
<?php include __DIR__ . '/../includes/auth-panel.php'; ?>
<main class="container auth" id="innhold"><section class="box form-box">
    <h1>Velg nytt passord</h1>
    <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($validFormat): ?>
    <form method="post" action="reset-password.php">
        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
        <input type="hidden" name="token" value="<?= escape($token) ?>">
        <?php $passwordLabel = 'Nytt passord'; include __DIR__ . '/../includes/password-fields.php'; ?>
        <button type="submit">Lagre nytt passord</button>
    </form>
    <?php endif; ?>
    <p class="auth-links"><a href="forgot-password.php">Be om en ny lenke</a> · <a href="../login.php">Tilbake til innlogging</a></p>
</section></main>
</body></html>
