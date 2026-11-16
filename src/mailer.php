<?php
namespace Saklig;

use PHPMailer\PHPMailer\PHPMailer;

/** Felles SMTP-sender for passordlenker og saksvarsler; bruker PHPMailer. */
class Mailer
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require __DIR__ . '/../config/mail.php';
    }

    /** Kaster RuntimeException hvis e-postoppsettet er ufullstendig eller usikkert. */
    public function assertConfigured(): void
    {
        $c = $this->config;
        $localTest = ($c['mode'] ?? 'smtp') === 'local';
        // Ukryptert sending uten innlogging tillates bare mot testinnboks på egen maskin.
        $validTransport = $localTest
            ? in_array($c['host'], ['127.0.0.1', '::1'], true) && $c['encryption'] === ''
            : !empty($c['username']) && !empty($c['password']) && in_array($c['encryption'], ['tls', 'ssl'], true);
        if (empty($c['enabled']) || empty($c['host']) || !$validTransport
            || !filter_var($c['from_address'], FILTER_VALIDATE_EMAIL)
            || (int) $c['port'] < 1 || (int) $c['port'] > 65535
            || !is_file(__DIR__ . '/../vendor/autoload.php')) {
            throw new \RuntimeException('E-post er ikke konfigurert.');
        }
        $this->url('');
    }

    /** Lager en absolutt lenke til nettsiden, brukt i e-poster. */
    public function url(string $path): string
    {
        // Bruk konfigurert nettadresse, ikke Host-headeren som en klient kan manipulere.
        $base = rtrim($this->config['app_url'], '/');
        $parts = parse_url($base);
        if (!filter_var($base, FILTER_VALIDATE_URL) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new \RuntimeException('Ugyldig APP_URL.');
        }
        return $base . '/' . ltrim($path, '/');
    }

    public function supportAddress(): string
    {
        return $this->config['support_address'];
    }

    /** Sender en ren tekst-e-post. Kaster RuntimeException hvis SMTP-serveren avviser den. */
    public function send(string $recipient, string $subject, string $body): void
    {
        $this->assertConfigured();
        require_once __DIR__ . '/../vendor/autoload.php';
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->Port = (int) $this->config['port'];
        $localTest = ($this->config['mode'] ?? 'smtp') === 'local';
        $mail->SMTPAuth = !$localTest;
        $mail->SMTPAutoTLS = !$localTest;
        $mail->Username = $this->config['username'];
        $mail->Password = $this->config['password'];
        $mail->SMTPSecure = $this->config['encryption'];
        $mail->Timeout = 10;
        $mail->Timelimit = 15;
        $mail->SMTPDebug = 0;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config['from_address'], $this->config['from_name']);
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        $mail->Body = $body;
        try {
            $mail->send();
        } catch (\PHPMailer\PHPMailer\Exception $error) {
            // Ikke send SMTP-detaljer eller hemmeligheter til nettleseren/loggen.
            throw new \RuntimeException('SMTP-serveren kunne ikke ta imot e-posten.');
        }
    }
}
