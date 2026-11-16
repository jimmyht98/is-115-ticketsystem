<?php
namespace Saklig;

require_once __DIR__ . '/../database/db_connection.php';
require_once __DIR__ . '/mailer.php';

/** Lagrer kontoer og håndterer engangslenker for passordtilbakestilling. */
final class UserRepository
{
    private Mailer $mailer;

    public function __construct(?Mailer $mailer = null)
    {
        $this->mailer = $mailer ?? new Mailer();
    }

    /** Finner én konto etter id, brukernavn eller e-post. */
    public function find(string $field, string $value): ?array
    {
        // Kolonnenavn kan ikke bindes som SQL-parametere, derfor brukes en fast tillatelsesliste.
        if (!in_array($field, ['id', 'username', 'email'], true)) {
            throw new \InvalidArgumentException('Ugyldig søkefelt.');
        }
        $stmt = \database_connection()->prepare("SELECT id, username, email, password, role FROM userdata WHERE $field = ? LIMIT 1");
        $stmt->bind_param('s', $value);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /** Oppretter en kundekonto med hashet passord. */
    public function register(string $username, string $email, string $password): void
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // Rollen utelates: databasens standardverdi er kunde, uavhengig av innsendte felt.
        $stmt = \database_connection()->prepare('INSERT INTO userdata (username, email, password) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $username, $email, $hash);
        $stmt->execute();
    }

    /** Lager en engangslenke for nytt passord og sender den på e-post, hvis kontoen finnes. */
    public function requestReset(string $email): void
    {
        $this->mailer->assertConfigured();
        $account = $this->find('email', $email);
        if (!$account) return;
        $db = \database_connection();
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $id = $account['id'];
        // Maks én utsending per konto per minutt; bare hashen lagres.
        $stmt = $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE token_hash = IF(created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE), VALUES(token_hash), token_hash), expires_at = IF(created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE), VALUES(expires_at), expires_at), created_at = IF(created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE), VALUES(created_at), created_at)');
        $stmt->bind_param('is', $id, $hash);
        $stmt->execute();
        if ($stmt->affected_rows === 0) return;
        $url = $this->mailer->url('registration/reset-password.php?token=' . $token);
        try {
            $this->mailer->send($account['email'], 'Tilbakestill passordet ditt hos Saklig', "Åpne lenken for å velge nytt passord (gyldig i 30 minutter):\n\n$url\n\nHvis du ikke ba om dette, kan du se bort fra e-posten.");
        } catch (\Throwable $error) {
            // Fjern bare vår lenke, slik at brukeren kan prøve igjen etter SMTP-feil.
            $stmt = $db->prepare('DELETE FROM password_resets WHERE user_id = ? AND token_hash = ?');
            $stmt->bind_param('is', $id, $hash);
            $stmt->execute();
            error_log('Saklig: passordlenke kunne ikke sendes. Kontroller e-postoppsettet.');
            // Samme svar for kjente og ukjente adresser skjuler hvilke kontoer som finnes.
        }
    }

    /** Bytter passord hvis lenken er gyldig og ubrukt. Returnerer false ellers. */
    public function resetPassword(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
        $db = \database_connection();
        // Radlåsen og transaksjonen sikrer at samme lenke ikke kan brukes samtidig to ganger.
        $db->begin_transaction();
        try {
            $hash = hash('sha256', $token);
            $stmt = $db->prepare('SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
            $stmt->bind_param('s', $hash);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if (!$row) {
                $db->rollback();
                return false;
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('UPDATE userdata SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $passwordHash, $row['user_id']);
            $stmt->execute();
            $stmt = $db->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $stmt->bind_param('i', $row['user_id']);
            $stmt->execute();
            $db->commit();
            return true;
        } catch (\Throwable $error) {
            $db->rollback();
            throw $error;
        }
    }
}
