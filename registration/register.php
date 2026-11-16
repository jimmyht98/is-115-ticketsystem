<?php
// Registrering av kundekonto. Nye kontoer får alltid rollen «kunde»; admin opprettes fra terminalen.
require_once __DIR__ . '/../includes/bootstrap.php';
if ($user) redirect('../index.php');
$navPrefix = '../'; // Lenkene i felles include-filer peker fra undermappen registration/.
$error = '';
$username = post_text('username');
$email = post_text('email');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = post_string('password');
    $confirmation = post_string('password_confirmation');
    $passwordError = \Saklig\Sikkerhet::passwordError($password, $confirmation);
    // Serveren validerer alle felt på nytt; HTML-attributtene i skjemaet er bare en hjelp for brukeren.
    if (!valid_token()) {
        $error = 'Skjemaet har utløpt. Last siden på nytt og prøv igjen.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,45}$/D', $username)) {
        $error = 'Brukernavnet må ha 3–45 tegn: bokstaver (a–z), tall, punktum, bindestrek eller understrek.';
    } elseif (in_array(strtolower($username), ['kunde', 'admin'], true)) {
        $error = 'Dette brukernavnet er reservert. Velg et annet.';
    } elseif (strlen($email) > 45 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Skriv inn en gyldig e-postadresse på maks. 45 tegn.';
    } elseif ($passwordError !== '') {
        $error = $passwordError;
    } else {
        try {
            $accounts = new \Saklig\UserRepository();
            // Unike indekser i databasen fanger også samtidige registreringer (feilkode 1062 nedenfor).
            if ($accounts->find('username', $username) || $accounts->find('email', $email)) {
                $error = 'Brukernavnet eller e-postadressen er allerede registrert.';
            } else {
                $accounts->register($username, $email, $password);
                $_SESSION['notice'] = 'Kontoen er opprettet. Du kan nå logge inn.';
                redirect('../login.php');
            }
        } catch (mysqli_sql_exception $exception) {
            $error = $exception->getCode() === 1062
                ? 'Brukernavnet eller e-postadressen er allerede registrert.'
                : 'Registrering er midlertidig utilgjengelig. Prøv igjen senere.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nb">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Registrer deg · Saklig</title><link rel="stylesheet" href="../style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>"></head>
<body class="auth-page">
<?php include __DIR__ . '/../includes/auth-panel.php'; ?>
<main class="container auth" id="innhold"><section class="box form-box">
    <h1>Registrer deg</h1>
    <p class="lead">Opprett en kundekonto for å sende inn og følge sakene dine.</p>
    <?php if ($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <form method="post" action="register.php">
        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
        <label for="username">Brukernavn</label>
        <input id="username" name="username" autocomplete="username" required minlength="3" maxlength="45" pattern="[a-zA-Z0-9_.\-]{3,45}" aria-describedby="username-help" value="<?= escape($username) ?>">
        <small id="username-help">3–45 tegn: a–z, tall, punktum, bindestrek eller understrek.</small>
        <label for="email">E-postadresse</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="45" value="<?= escape($email) ?>">
        <?php $passwordLabel = 'Passord'; include __DIR__ . '/../includes/password-fields.php'; ?>
        <button type="submit">Opprett konto</button>
    </form>
    <p class="auth-links">Har du en konto? <a href="../login.php">Logg inn</a></p>
</section></main>
</body></html>
