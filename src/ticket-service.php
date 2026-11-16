<?php
namespace Saklig;

use DomainException;

require_once __DIR__ . '/ticket-notifications.php';

/** Saksregler og autorisasjon gjelder også når klassen brukes fra andre skript. */
final class TicketService
{
    public const STATUSES = ['Åpen', 'Under behandling', 'Løst'];
    public const CATEGORIES = ['teknisk' => 'Teknisk støtte', 'faktura' => 'Betaling og faktura', 'generelt' => 'Generelt'];
    private TicketRepository $repository;
    private Auth $auth;
    private TicketNotifications $notifications;

    public function __construct(TicketRepository $repository, Auth $auth, ?TicketNotifications $notifications = null)
    {
        $this->repository = $repository;
        $this->auth = $auth;
        $this->notifications = $notifications ?? new TicketNotifications();
    }

    /** Stopper handlingen med en feilmelding hvis innlogget bruker ikke har rollen. */
    private function requireRole(string $role): array
    {
        $user = $this->auth->user();
        if (!$user || $user['role'] !== $role) {
            throw new DomainException('Du har ikke tilgang til denne handlingen.');
        }
        return $user;
    }

    /** Sakene innlogget bruker har lov til å se: alle for admin, egne for kunde. */
    public function visible(): array
    {
        $user = $this->auth->user();
        if (!$user) return [];
        return $this->repository->all($user['role'] === 'admin' ? null : $user['id']);
    }

    /** Henter én sak hvis brukeren har tilgang til den. */
    public function find(int $id): ?array
    {
        $ticket = $this->repository->find($id);
        // Samme resultat for ukjent ID og manglende tilgang skjuler andre kunders saker
        return $ticket && $this->auth->canView($ticket) ? $ticket : null;
    }

    /** Kunden oppretter en sak. Kaster DomainException med feilmeldinger ved ugyldige felt. */
    public function create(array $values, $file = null): int
    {
        $user = $this->requireRole('kunde');
        $errors = TicketValidator::validate($values, self::CATEGORIES);
        $attachment = Vedlegg::read($file, $errors);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        $ticket = [
            // Kontaktadressen kan endres, men eierskap følger alltid innlogget konto
            'customer_id' => $user['id'], 'customer' => $values['navn'],
            // Varsler går til kontoadressen, ikke et fritt utfylt kontaktfelt.
            'notification_email' => $user['email'],
            'email' => $values['epost'], 'subject' => $values['emne'],
            'category' => self::CATEGORIES[$values['kategori']], 'priority' => 'Normal',
            'owner' => '', 'status' => 'Åpen', 'attachment' => $attachment,
            'history' => [$this->entry($user['name'], $values['beskrivelse'], 'message')],
        ];
        $id = $this->repository->insert($ticket);
        $this->notifications->created($id, $ticket);
        return $id;
    }

    /** Admin tar en ledig sak og blir ansvarlig for den. */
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

    /** Admin legger til et svar og/eller endrer status. Kunden varsles på e-post. */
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
        $this->notifications->updated($id, $ticket, $reply !== '');
    }

    /** Lager én linje i historikken. Typen styrer visningen: message (kunde), reply (support) eller event. */
    private function entry(string $author, string $text, string $type): array
    {
        return ['author' => $author, 'text' => $text, 'type' => $type,
            'time' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Oslo')))->format('Y-m-d H:i')];
    }
}
