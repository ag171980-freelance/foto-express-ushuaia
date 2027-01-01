<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\View;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/** Manda los mails con las plantillas de views/emails. En local los guarda en storage/logs/mails.log. */
final class Mailer
{
    public function __construct(private Config $config, private View $view, private Settings $settings, private EmailImages $images)
    {
    }

    /** Un mail que falla queda registrado, pero no corta la compra. */
    public function send(string $to, string $subject, string $template, array $data = [], string $replyTo = ''): bool
    {
        if ($to === '') {
            return false;
        }
        try {
            $this->images->take();   // las de un mail anterior que haya fallado
            $html = $this->view->render("emails/$template", $data + ['subject' => $subject], 'layouts/email');
            $this->config->get('mail.driver') === 'smtp'
                ? $this->sendSmtp($to, $subject, $html, $replyTo)
                : $this->log($to, $subject, $html);
            return true;
        } catch (Throwable $e) {
            error_log("No se pudo mandar el mail \"$subject\": " . $e->getMessage());
            return false;
        }
    }

    private function sendSmtp(string $to, string $subject, string $html, string $replyTo): void
    {
        $mail = $this->config->get('mail');
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $mail['host'];
        $mailer->Port = $mail['port'];
        $mailer->SMTPSecure = $mail['encryption'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $mail['user'];
        $mailer->Password = $mail['pass'];
        $mailer->Timeout = 10;
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($mail['from'], (string) $this->settings->get('name'));
        $mailer->addAddress($to);
        $replyTo = $replyTo ?: (string) $this->settings->get('email');
        if ($replyTo !== '') {
            $mailer->addReplyTo($replyTo);
        }
        foreach ($this->images->take() as $name => [$content, $type]) {
            $mailer->addStringEmbeddedImage($content, $name, $name, PHPMailer::ENCODING_BASE64, $type);
        }
        $mailer->isHTML();
        $mailer->Subject = $subject;
        $mailer->Body = $html;
        $mailer->AltBody = self::plainText($html);
        $mailer->send();
    }

    /** Versión sin formato: sin los adornos marcados con <!--visual--> y con la dirección de cada enlace. */
    private static function plainText(string $html): string
    {
        $text = (string) preg_replace(
            ['/<head>.*?<\/head>/s', '/<!--visual-->.*?<!--\/visual-->/s', '/<a [^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/s', '/\s+/', '/<(br|\/p|\/tr|\/h1|\/div)[^>]*>/', '/<\/td>/'],
            ['', '', '$2: $1', ' ', "\n", ' '],
            $html
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        return trim((string) preg_replace(['/[ \t]+/', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $text));
    }

    private function log(string $to, string $subject, string $html): void
    {
        $entry = sprintf("===== %s | Para: %s | %s\n%s\n\n", date('Y-m-d H:i:s'), $to, $subject, $html);
        file_put_contents(ROOT . '/storage/logs/mails.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
