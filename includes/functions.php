<?php
function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function require_role(?string $role = null): void
{
    global $user;
    if (!$user) redirect('login.php');
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Du har ikke tilgang til denne siden.');
    }
}

function post_text(string $name): string
{
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
}

function flash_notice(): string
{
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    return $notice;
}

// Tynne visningshjelpere holder HTML-malene lesbare uten å duplisere sikkerhetsregler.
function escape(string $value): string
{
    return \Saklig\Sikkerhet::escape($value);
}

function valid_token(): bool
{
    return \Saklig\Sikkerhet::validToken($_POST['csrf'] ?? null);
}

function status_class(string $status): string
{
    return ['Åpen' => 'open', 'Under behandling' => 'active', 'Løst' => 'resolved'][$status] ?? 'open';
}
