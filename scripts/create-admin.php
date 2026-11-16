<?php
// Bare tilgjengelig fra terminalen; registreringsskjemaet oppretter alltid kunder.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/user-repository.php';
$username = $argv[1] ?? '';
$email = $argv[2] ?? '';
if (!preg_match('/^[a-zA-Z0-9_.-]{3,45}$/D', $username) || strlen($email) > 45 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Bruk: php scripts/create-admin.php brukernavn e-postadresse\n");
    exit(1);
}
try {
    (new \Saklig\Mailer())->assertConfigured();
    $repo = new \Saklig\UserRepository();
    if ($repo->find('username', $username) || $repo->find('email', $email)) {
        throw new RuntimeException('Brukernavnet eller e-postadressen finnes allerede. Ingen konto er endret.');
    }
    // Et tilfeldig, ukjent passord hindrer innlogging før admin velger sitt eget via e-post.
    $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $stmt = database_connection()->prepare("INSERT INTO userdata (username, email, password, role) VALUES (?, ?, ?, 'admin')");
    $stmt->bind_param('sss', $username, $email, $hash);
    $stmt->execute();
    $repo->requestReset($email);
    echo "Adminkonto opprettet: $username. Velg passord via tilbakestillingsmeldingen. Hvis den ikke kommer frem, bruk Glemt passord.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Kunne ikke fullføre opprettelsen. Kontroller database, e-postoppsett og om brukernavn/e-post allerede finnes.\n");
    exit(1);
}
