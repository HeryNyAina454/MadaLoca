<?php
// Envoi des e-mails.
// Par défaut l'envoi est SIMULÉ : chaque message est écrit dans un fichier texte de storage/mails/
// (un fichier par message) et résumé dans storage/mails/mails.log.
// Pour la démonstration : `php tools/dernier-mail.php` affiche le dernier message envoyé.
class Mailer
{
    private const DIR = __DIR__ . '/../../storage/mails';

    public static function send(string $to, string $subject, string $body): void
    {
        if (MAIL_MODE === 'mail') {
            $headers = 'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
            if (!mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)) {
                error_log('[MadaLoca] Échec de l\'envoi d\'un e-mail à ' . $to);
            }
            return;
        }

        if (!is_dir(self::DIR)) {
            mkdir(self::DIR, 0770, true);
        }
        $date = date('Y-m-d H:i:s');
        $content = "De : " . MAIL_FROM . "\nÀ : $to\nDate : $date\nObjet : $subject\n\n$body\n";
        $name = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents(self::DIR . '/' . $name, $content);
        file_put_contents(self::DIR . '/mails.log', "$date\t$to\t$subject\t$name\n", FILE_APPEND);
    }
}
