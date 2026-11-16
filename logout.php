<?php
// Utlogging krever POST og gyldig CSRF-token, slik at en lenke på en annen nettside
// ikke kan logge brukeren ut.
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_token()) {
    http_response_code(403);
    exit('Ugyldig utlogging. Bruk knappen i menyen.');
}
$auth->logout();
redirect('login.php');
