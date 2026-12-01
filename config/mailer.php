<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Mailer — Client SMTP STARTTLS en PHP pur (compatible Gmail SMTP sans Composer)
 */
final class Mailer
{
    public static function isConfigured(): bool
    {
        return app_env('SMTP_USER') !== '' && app_env('SMTP_PASS') !== '';
    }

    /**
     * Envoie un email HTML via SMTP STARTTLS (ex: smtp.gmail.com:587).
     *
     * @return array{sent: bool, error?: string}
     */
    public static function sendHtml(string $toEmail, string $subject, string $htmlBody): array
    {
        $host = app_env('SMTP_HOST', 'smtp.gmail.com');
        $port = (int) app_env('SMTP_PORT', '587');
        $user = app_env('SMTP_USER', '');
        $pass = preg_replace('/\s+/', '', app_env('SMTP_PASS', '')) ?? '';
        $fromName = app_env('SMTP_FROM_NAME', 'Rendezvouya Santé');

        if ($user === '' || $pass === '') {
            return ['sent' => false, 'error' => 'SMTP non configuré (SMTP_USER / SMTP_PASS manquant).'];
        }

        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 12);
        if (!$socket) {
            return ['sent' => false, 'error' => "Connexion SMTP impossible : {$errstr} ({$errno})"];
        }
        stream_set_timeout($socket, 12);

        $read = static function () use ($socket): string {
            $resp = '';
            while (($line = fgets($socket, 515)) !== false) {
                $resp .= $line;
                if (strlen($line) >= 4 && $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };

        $cmd = static function (string $command, int $expectedCode) use ($socket, $read): bool {
            fwrite($socket, $command . "\r\n");
            $resp = $read();
            return str_starts_with($resp, (string) $expectedCode);
        };

        try {
            if (!str_starts_with($read(), '220')) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Bannière SMTP invalide.'];
            }
            if (!$cmd('EHLO rendezvouya.tn', 250)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'EHLO refusé par le serveur SMTP.'];
            }
            if (!$cmd('STARTTLS', 220)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'STARTTLS refusé par le serveur SMTP.'];
            }
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Échec du chiffrement TLS SMTP.'];
            }
            if (!$cmd('EHLO rendezvouya.tn', 250)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'EHLO post-TLS refusé.'];
            }
            if (!$cmd('AUTH LOGIN', 334) || !$cmd(base64_encode($user), 334) || !$cmd(base64_encode($pass), 235)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Authentification SMTP refusée (vérifiez le mot de passe d\'application Gmail).'];
            }
            if (!$cmd("MAIL FROM:<{$user}>", 250) || !$cmd("RCPT TO:<{$toEmail}>", 250) || !$cmd('DATA', 354)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Expéditeur ou destinataire SMTP refusé.'];
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $headers = [
                "From: {$encodedFrom} <{$user}>",
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";

            if (!$cmd($payload, 250)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Envoi du corps de l\'email refusé.'];
            }

            $cmd('QUIT', 221);
            fclose($socket);
            return ['sent' => true];
        } catch (Throwable $e) {
            @fclose($socket);
            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }
}
