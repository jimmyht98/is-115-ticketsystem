<?php
// Lokale innstillinger overstyrer standardene. Hemmeligheter skal ikke inn i Git.
$config = [
    'mode' => getenv('MAIL_MODE') ?: 'smtp',
    'enabled' => filter_var(getenv('MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'app_url' => getenv('APP_URL') ?: 'http://localhost/is-115-ticketsystem',
    'host' => getenv('SMTP_HOST') ?: '',
    'port' => (int) (getenv('SMTP_PORT') ?: 587),
    'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
    'username' => getenv('SMTP_USERNAME') ?: '',
    'password' => getenv('SMTP_PASSWORD') ?: '',
    'from_address' => getenv('MAIL_FROM') ?: '',
    'from_name' => 'Saklig kundeservice',
    'support_address' => getenv('MAIL_SUPPORT') ?: '',
];
$local = __DIR__ . '/mail.local.php';
return is_file($local) ? array_replace($config, require $local) : $config;
