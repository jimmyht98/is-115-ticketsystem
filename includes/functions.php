<?php
// Små hjelpefunksjoner for sidene. Sikkerhetslogikken ligger i klassene i src/.

/** POST/redirect/GET: 303 gjør at en sideoppdatering ikke sender skjemaet på nytt. */
function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Sender ikke-innloggede til innlogging, og gir 403 hvis brukeren har feil rolle. */
function require_role(?string $role = null): void
{
    global $user;
    if (!$user) redirect('login.php');
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Du har ikke tilgang til denne siden.');
    }
}

// Avviser arrays og bevarer mellomrom; brukes blant annet for passord.
function post_string(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

/** Som post_string(), men uten mellomrom i start og slutt. Brukes for vanlige tekstfelt. */
function post_text(string $name): string
{
    return trim(post_string($name));
}

// Meldingen vises én gang etter redirect og fjernes deretter fra sesjonen.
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

/** Kontrollerer CSRF-tokenet fra skjemaet mot tokenet i sesjonen. */
function valid_token(): bool
{
    return \Saklig\Sikkerhet::validToken($_POST['csrf'] ?? null);
}

/** Oversetter en status til CSS-klassen som gir statusmerket riktig farge. */
function status_class(string $status): string
{
    return ['Åpen' => 'open', 'Under behandling' => 'active', 'Løst' => 'resolved'][$status] ?? 'open';
}
