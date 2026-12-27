<?php

declare(strict_types=1);

namespace App\Core;

/** MAIL_DRIVER=log writes messages to storage/mail for local work. MAIL_DRIVER=mail sends them. */
final class Mailer
{
    public function __construct(private readonly Config $config, private readonly string $logDirectory)
    {
    }

    public function send(string $to, string $subject, string $body): void
    {
        if ($this->config->get('MAIL_DRIVER', 'log') === 'mail') {
            $sent = mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, [
                'From' => $this->config->require('MAIL_FROM'),
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
            if (!$sent) {
                error_log('Email could not be handed to the mail server.');
            }

            return;
        }

        $file = $this->logDirectory . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
        file_put_contents($file, "To: {$to}\nSubject: {$subject}\n\n{$body}\n");
    }
}
