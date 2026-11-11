<?php
namespace Saklig;

use DomainException;

/** Saksregler og autorisasjon gjelder også når klassen brukes fra andre skript. */
final class TicketService
{
    public const STATUSES = ['Åpen', 'Under behandling', 'Løst'];
    public const CATEGORIES = ['teknisk' => 'Teknisk støtte', 'faktura' => 'Betaling og faktura', 'generelt' => 'Generelt'];
    private TicketRepository $repository;
    private Auth $auth;

    public function __construct(TicketRepository $repository, Auth $auth)
    {
        $this->repository = $repository;
        $this->auth = $auth;
    }

    private function requireRole(string $role): array
    {
        $user = $this->auth->user();
        if (!$user || $user['role'] !== $role) {
            throw new DomainException('Du har ikke tilgang til denne handlingen.');
        }
        return $user;
    }

    public function visible(): array
    {
        return array_filter($this->repository->all(), [$this->auth, 'canView']);
    }

    public function find(int $id): ?array
    {
        $ticket = $this->repository->find($id);
        // Samme resultat for ukjent ID og manglende tilgang skjuler andre kunders saker.
        return $ticket && $this->auth->canView($ticket) ? $ticket : null;
    }

    public function create(array $values, $file = null): int
    {
        $user = $this->requireRole('kunde');
        $errors = TicketValidator::validate($values, self::CATEGORIES);
        $attachment = Vedlegg::read($file, $errors);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        return $this->repository->insert([
            // Kontaktadressen kan endres, men eierskap følger alltid innlogget konto.
            'customer_id' => $user['id'], 'customer' => $values['navn'],
            'email' => $values['epost'], 'subject' => $values['emne'],
            'category' => self::CATEGORIES[$values['kategori']], 'priority' => 'Normal',
            'owner' => '', 'status' => 'Åpen', 'attachment' => $attachment,
            'history' => [$this->entry($user['name'], $values['beskrivelse'], 'message')],
        ]);
    }

    public function assign(int $id): void
    {
        $user = $this->requireRole('admin');
        $ticket = $this->repository->find($id);
        if (!$ticket) throw new DomainException('Velg en gyldig sak.');
        if ($ticket['owner'] !== '') throw new DomainException('Saken er allerede tildelt.');
        $ticket['owner'] = $user['name'];
        $ticket['history'][] = $this->entry($user['name'], 'Saken er tildelt ' . $user['name'] . '.', 'event');
        $this->repository->save($id, $ticket);
    }

    public function update(int $id, string $reply, string $status): void
    {
        $user = $this->requireRole('admin');
        $ticket = $this->repository->find($id);
        if (!$ticket) throw new DomainException('Fant ikke saken.');
        if (!in_array($status, self::STATUSES, true)) throw new DomainException('Velg en gyldig status.');
        if (!Sikkerhet::validText($reply, 0, 5000)) throw new DomainException('Svaret kan inneholde maksimalt 5000 tegn.');
        if ($reply === '' && $status === $ticket['status']) throw new DomainException('Skriv et svar eller velg en annen status.');
        if ($reply !== '') $ticket['history'][] = $this->entry($user['name'], $reply, 'reply');
        if ($status !== $ticket['status']) {
            $ticket['history'][] = $this->entry($user['name'], 'Status endret fra ' . $ticket['status'] . ' til ' . $status . '.', 'event');
            $ticket['status'] = $status;
        }
        $this->repository->save($id, $ticket);
    }

    private function entry(string $author, string $text, string $type): array
    {
        return ['author' => $author, 'text' => $text, 'type' => $type,
            'time' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Oslo')))->format('Y-m-d H:i')];
    }
}
