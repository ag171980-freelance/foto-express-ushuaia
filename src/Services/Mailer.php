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
    public function __construct(private Config $config, private View $view, private Settings $settings)
    {
    }

    /** Un mail que falla queda registrado, pero no corta la compra. */
    public function send(string $to, string $subject, string $template, array $data = [], string $replyTo = ''): bool
    {
        if ($to === '') {
            return false;
        }
        try {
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
        $mailer->isHTML();
        $mailer->Subject = $subject;
        $mailer->Body = $html;
        $mailer->AltBody = trim(html_entity_decode(strip_tags((string) preg_replace('/<(br|\/p|\/tr|\/h1)[^>]*>/', "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $mailer->send();
    }

    private function log(string $to, string $subject, string $html): void
    {
        $entry = sprintf("===== %s | Para: %s | %s\n%s\n\n", date('Y-m-d H:i:s'), $to, $subject, $html);
        file_put_contents(ROOT . '/storage/logs/mails.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
