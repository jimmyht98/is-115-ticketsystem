<?php
namespace Saklig;
require_once __DIR__ . '/../database/db_connection.php';

/** Varig sakslager. Historikken lagres som JSON, vedlegg som binærdata. */
final class TicketRepository
{
    /** Henter alle saker, eller bare én kundes saker når $customerId er satt. Nyeste først. */
    public function all(?string $customerId = null): array
    {
        // Listene trenger bare vedleggsmetadata, ikke selve filinnholdet.
        $sql = 'SELECT id, customer_id, customer, email, notification_email, subject, category, priority, owner, status, history, attachment_name, attachment_mime, version FROM tickets';
        if ($customerId !== null) {
            $stmt = \database_connection()->prepare($sql . ' WHERE customer_id = ? ORDER BY id DESC');
            $id = $this->databaseId($customerId);
            $stmt->bind_param('i', $id);
        } else {
            $stmt = \database_connection()->prepare($sql . ' ORDER BY id DESC');
        }
        $stmt->execute();
        $tickets = [];
        foreach ($stmt->get_result() as $row) $tickets[(int) $row['id']] = $this->hydrate($row);
        return $tickets;
    }

    /** Henter én sak med vedlegg, eller null hvis den ikke finnes. Tilgang kontrolleres i TicketService. */
    public function find(int $id): ?array
    {
        $stmt = \database_connection()->prepare('SELECT * FROM tickets WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $this->hydrate($row) : null;
    }

    /** Lagrer en ny sak og returnerer saksnummeret. */
    public function insert(array $ticket): int
    {
        $db = \database_connection();
        $stmt = $db->prepare('INSERT INTO tickets (customer_id, customer, email, notification_email, subject, category, priority, owner, status, history, attachment_name, attachment_mime, attachment_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $customerId = $this->databaseId($ticket['customer_id']);
        $history = json_encode($ticket['history'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $name = $ticket['attachment']['name'] ?? null;
        $mime = $ticket['attachment']['mime'] ?? null;
        $data = $ticket['attachment']['data'] ?? null;
        $notificationEmail = $ticket['notification_email'] ?? $ticket['email'];
        $stmt->bind_param('issssssssssss', $customerId, $ticket['customer'], $ticket['email'], $notificationEmail,
            $ticket['subject'], $ticket['category'], $ticket['priority'], $ticket['owner'], $ticket['status'],
            $history, $name, $mime, $data);
        $stmt->execute();
        return (int) $db->insert_id;
    }

    /** Lagrer ansvarlig, status og historikk hvis saken ikke er endret siden den ble lest. */
    public function save(int $id, array $ticket): void
    {
        // Optimistisk låsing: to administratorer skal ikke overskrive hverandres svar/tildeling.
        $stmt = \database_connection()->prepare('UPDATE tickets SET owner = ?, status = ?, history = ?, version = version + 1 WHERE id = ? AND version = ?');
        $history = json_encode($ticket['history'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $stmt->bind_param('sssii', $ticket['owner'], $ticket['status'], $history, $id, $ticket['version']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new \DomainException('Saken er endret av en annen bruker. Last siden på nytt og prøv igjen.');
        }
    }

    /** Gjør sesjonens bruker-ID («db:12») om til databasens heltalls-ID. */
    private function databaseId(string $id): int
    {
        if (!preg_match('/^db:([1-9][0-9]*)$/D', $id, $match)) throw new \DomainException('Ugyldig kundekonto.');
        return (int) $match[1];
    }

    private function hydrate(array $row): array
    {
        // Tilpass databaseraden til samme format som autentisering og visningssidene bruker.
        $row['customer_id'] = 'db:' . $row['customer_id'];
        $row['history'] = json_decode($row['history'], true, 512, JSON_THROW_ON_ERROR);
        $row['version'] = (int) $row['version'];
        $row['attachment'] = $row['attachment_name'] === null ? null : [
            'name' => $row['attachment_name'], 'mime' => $row['attachment_mime'], 'data' => $row['attachment_data'] ?? '',
        ];
        unset($row['attachment_name'], $row['attachment_mime'], $row['attachment_data']);
        return $row;
    }
}
