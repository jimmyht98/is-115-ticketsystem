<?php
// Felles oppsett for databasetestene. Kjøres kun fra terminalen.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

// Midlertidige tabeller er bare synlige i denne forbindelsen og slettes når testen slutter.
// MySQL støtter ikke fremmednøkler på midlertidige tabeller.
$db = database_connection();
foreach (['userdata', 'password_resets', 'tickets'] as $table) {
    $ddl = $db->query('SHOW CREATE TABLE ' . $table)->fetch_row()[1];
    $ddl = preg_replace('/,\n\s*CONSTRAINT[^\n]+/', '', $ddl);
    $db->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
}
