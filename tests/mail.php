<?php
// Tester passordlenker og saksvarsler med en simulert e-postsender. Ingen e-post sendes.
require __DIR__ . '/bootstrap.php';

// Lagrer meldingene i en liste i stedet for å sende dem, og kan simulere SMTP-feil.
class RecordingMailer extends \Saklig\Mailer
{
    public array $messages = [];
    public bool $fail = false;
    public function assertConfigured(): void {}
    public function url(string $path): string { return 'https://saklig.example/' . $path; }
    public function supportAddress(): string { return 'support@example.com'; }
    public function send(string $recipient, string $subject, string $body): void
    {
        if ($this->fail) throw new RuntimeException('Simulert SMTP-feil');
        $this->messages[] = compact('recipient', 'subject', 'body');
    }
}
$mailer = new RecordingMailer();
$repo = new \Saklig\UserRepository($mailer);
$repo->register('mailtest', 'customer@example.com', 'Testpassord123!');
$repo->requestReset('unknown@example.com');
check(count($mailer->messages) === 0, 'Ukjent adresse skal ikke motta e-post');
$repo->requestReset('customer@example.com');
check(count($mailer->messages) === 1, 'Passordlenke sendes');
preg_match('/token=([a-f0-9]{64})/', $mailer->messages[0]['body'], $matches);
check(isset($matches[1]), 'E-posten har en lenke');
$stored = $db->query('SELECT token_hash FROM password_resets')->fetch_assoc();
check($stored['token_hash'] === hash('sha256', $matches[1]), 'Kun tokenhash lagres');
$repo->requestReset('customer@example.com');
check(count($mailer->messages) === 1, 'Begrenser gjentatt utsending');
check($repo->resetPassword($matches[1], 'Nyttpassord123!'), 'Sendt lenke fungerer');
$mailer->fail = true;
$repo->requestReset('customer@example.com');
check((int) $db->query('SELECT COUNT(*) FROM password_resets')->fetch_row()[0] === 0, 'Feilet utsending fjerner token');
$mailer->fail = false;
$repo->requestReset('customer@example.com');
check(count($mailer->messages) === 2, 'Ny utsending etter feil fungerer');
$auth = new \Saklig\Auth();
check($auth->login('mailtest', 'Nyttpassord123!'), 'Kundeinnlogging');
$tickets = new \Saklig\TicketRepository();
$service = new \Saklig\TicketService($tickets, $auth, new \Saklig\TicketNotifications($mailer));
$id = $service->create(['navn' => 'Test Kunde', 'epost' => 'other@example.com', 'emne' => 'En testsak', 'kategori' => 'generelt', 'beskrivelse' => 'En beskrivelse av saken som skal være privat.']);
check(count($mailer->messages) === 4, 'Ny sak varsler kunde og support');
check($mailer->messages[2]['recipient'] === 'customer@example.com', 'Varsling bruker kontoadressen');
check($mailer->messages[3]['recipient'] === 'support@example.com', 'Support får ny sak');
check(!str_contains($mailer->messages[2]['body'], 'privat'), 'Saksinnhold sendes ikke');
$repo->register('testsupport', 'testsupport@example.test', 'TestAdmin123!');
$db->query("UPDATE userdata SET role = 'admin' WHERE username = 'testsupport'");
check($auth->login('testsupport', 'TestAdmin123!'), 'Admininnlogging');
$service->update($id, 'Privat svar fra support', 'Under behandling');
check(count($mailer->messages) === 5, 'Svar og statusendring gir ett varsel');
check(!str_contains($mailer->messages[4]['body'], 'Privat svar'), 'Svartekst sendes ikke');
$service->update($id, '', 'Løst');
check(count($mailer->messages) === 6, 'Statusendring varsler');
$mailer->fail = true;
$service->update($id, 'Et nytt svar', 'Løst');
check(count($tickets->find($id)['history']) === 5, 'SMTP-feil hindrer ikke lagring');
echo "OK: passordlenker, ukjent adresse, begrensning, SMTP-feil, retry og saksvarsler. Ingen e-post er sendt.\n";
