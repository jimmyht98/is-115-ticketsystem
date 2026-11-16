<?php
// Behandler skjemaet for ny sak i index.php. Kjøres før HTML, slik at redirect er mulig.
require_once __DIR__ . '/bootstrap.php';
require_role('kunde');

// Navn og e-post fylles ut fra kontoen, men kunden kan endre kontaktinformasjonen.
$values = ['navn' => $user['name'], 'epost' => $user['email'],
    'kategori' => '', 'emne' => '', 'beskrivelse' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($values) as $key) {
        $values[$key] = post_text($key);
    }
    // CSRF hører til HTTP-grensen. Klassen kontrollerer rolle, felter og vedlegg.
    // Avvis før filen leses eller tilstanden endres dersom token mangler.
    if (!valid_token()) {
        $errors[] = 'Skjemaet har utløpt eller innsendingen er for stor. Last siden på nytt og prøv igjen.';
    } else {
        try {
            $id = $ticketService->create($values, $_FILES['vedlegg'] ?? null);
            $_SESSION['notice'] = 'Sak #' . $id . ' er opprettet.';
            // POST/redirect/GET hindrer ny opprettelse ved vanlig sideoppdatering.
            redirect('mine-saker.php');
        } catch (DomainException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}
