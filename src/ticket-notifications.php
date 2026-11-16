<?php
namespace Saklig;
require_once __DIR__ . '/mailer.php';

/** Lager varseltekster og isolerer e-postfeil fra allerede lagrede saksendringer. */
final class TicketNotifications
{
    private Mailer $mailer;

    public function __construct(?Mailer $mailer = null)
    {
        $this->mailer = $mailer ?? new Mailer();
    }

    /** Bekreftelse til kunden og varsel til support når en ny sak er opprettet. */
    public function created(int $id, array $ticket): void
    {
        $this->notify($ticket['notification_email'] ?? '', "Sak #$id er mottatt", "Vi har mottatt saken din. Status: Åpen.", $id);
        $support = $this->mailer->supportAddress();
        if ($support !== '') $this->notify($support, "Ny sak #$id", 'En kunde har opprettet en ny sak.', $id);
    }

    /** Varsler kunden om svar eller statusendring. */
    public function updated(int $id, array $ticket, bool $hasReply): void
    {
        $message = $hasReply ? 'Support har svart på saken din.' : 'Status på saken din er endret.';
        $this->notify($ticket['notification_email'] ?? '', "Oppdatering i sak #$id", $message . "\nStatus: " . $ticket['status'], $id);
    }

    private function notify(string $recipient, string $subject, string $message, int $id): void
    {
        if ($recipient === '') return;
        try {
            // Saksinnhold og vedlegg sendes ikke på e-post. Siden krever innlogging.
            $url = $this->mailer->url('ticket-detaljer.php?id=' . $id);
            $this->mailer->send($recipient, $subject, $message . "\n\nÅpne saken (krever innlogging):\n" . $url);
        } catch (\Throwable $error) {
            // Saken er allerede lagret. E-postfeil skal ikke føre til dobbelt innsending.
            error_log('Saklig: saksvarsel kunne ikke sendes for sak ' . $id . '. Kontroller e-postoppsettet.');
        }
    }
}
