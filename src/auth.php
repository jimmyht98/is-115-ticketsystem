<?php
namespace Saklig;

/** Identitet og rolle kommer fra serverens kontoliste, aldri fra skjemaets rollefelt. */
final class Auth
{
    private array $users;

    public function __construct(array $users)
    {
        $this->users = $users;
    }

    public function user(): ?array
    {
        return $this->users[$_SESSION['user_id'] ?? ''] ?? null;
    }

    public function login(string $username, string $password): bool
    {
        $account = $this->users[$username] ?? null;
        if (!$account || strlen($password) > 200 || !password_verify($password, $account['hash'])) {
            return false;
        }
        // Ny ID hindrer at en kjent sesjons-ID videreføres etter autentisering.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $account['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return true;
    }

    public function logout(): void
    {
        // Demoen beholder saker ved rollebytte. Kun identitet og varsel fjernes.
        unset($_SESSION['user_id'], $_SESSION['notice']);
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public function canView(array $ticket): bool
    {
        $user = $this->user();
        return $user !== null && ($user['role'] === 'admin'
            || ($ticket['customer_id'] ?? '') === $user['id']);
    }
}
