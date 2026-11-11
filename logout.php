<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_token()) {
    http_response_code(403);
    exit('Ugyldig utlogging. Bruk knappen i menyen.');
}
$auth->logout();
redirect('login.php');
