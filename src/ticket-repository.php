<?php
namespace Saklig;

/** Sesjonslager for demoen */
final class TicketRepository
{
    public function __construct()
    {
        // En ny nettlesersesjon har ingen saker ennå
        $_SESSION['tickets'] ??= [];
    }

    public function all(): array
    {
        return $_SESSION['tickets'];
    }

    public function find(int $id): ?array
    {
        return $_SESSION['tickets'][$id] ?? null;
    }

    public function insert(array $ticket): int
    {
        // PHP låser sesjonen under forespørselen; ID og lagring skjer under samme lås.
        $id = max(array_merge([1000], array_keys($this->all()))) + 1;
        $_SESSION['tickets'][$id] = $ticket;
        return $id;
    }

    public function save(int $id, array $ticket): void
    {
        if ($this->find($id) === null) {
            throw new \DomainException('Fant ikke saken.');
        }
        $_SESSION['tickets'][$id] = $ticket;
    }
}
