<?php
namespace Saklig;

require_once __DIR__ . '/user-repository.php';

/** Identitet og rolle leses alltid fra databasen, aldri fra innsendte rollefelt. */
final class Auth
{
    /** Returnerer innlogget bruker, eller null hvis sesjonen mangler eller er ugyldig. */
    public function user(): ?array
    {
        $id = $_SESSION['user_id'] ?? '';
        if (str_starts_with($id, 'db:')) {
            try {
                $row = (new UserRepository())->find('id', substr($id, 3));
            } catch (\mysqli_sql_exception $error) {
                error_log('Saklig: database utilgjengelig ved sesjonskontroll.');
                return null;
            }
            // Et passordbytte endrer hashen og gjør tidligere innlogginger ugyldige.
            if (!$row || !hash_equals($_SESSION['password_version'] ?? '', hash('sha256', $row['password']))) return null;
            return ['id' => 'db:' . $row['id'], 'name' => $row['username'], 'email' => $row['email'], 'role' => $row['role']];
        }
        return null;
    }

    /** Kontrollerer brukernavn og passord og starter en ny innlogget sesjon. */
    public function login(string $username, string $password): bool
    {
        $row = (new UserRepository())->find('username', $username);
        $account = $row ? ['id' => 'db:' . $row['id'], 'hash' => $row['password']] : null;
        if (!$account || strlen($password) > 200 || !password_verify($password, $account['hash'])) {
            return false;
        }
        // Ny ID hindrer at en kjent sesjons-ID videreføres etter autentisering.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $account['id'];
        $_SESSION['password_version'] = hash('sha256', $account['hash']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return true;
    }

    /** Avslutter innloggingen, men beholder sesjonen med et nytt CSRF-token. */
    public function logout(): void
    {
        // Saker ligger i databasen og påvirkes ikke av utlogging.
        unset($_SESSION['user_id'], $_SESSION['notice'], $_SESSION['password_version']);
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    /** Admin kan se alle saker; en kunde bare sine egne. */
    public function canView(array $ticket): bool
    {
        $user = $this->user();
        return $user !== null && ($user['role'] === 'admin'
            || ($ticket['customer_id'] ?? '') === $user['id']);
    }
}
