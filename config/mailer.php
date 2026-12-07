<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Mailer — Envoi d'emails HTML en PHP pur :
 *  1) Webhook HTTPS Google Apps Script (port 443 — gratuit via Gmail sans SMTP 587)
 *  2) API HTTPS Brevo (port 443 — compatible Railway Free/Trial)
 *  3) Repli SMTP STARTTLS (port 587 — compatible Gmail SMTP en local / XAMPP sans Composer)
 */
final class Mailer
{
    public static function isConfigured(): bool
    {
        if (app_env('MAIL_WEBHOOK_URL') !== '') {
            return true;
        }
        if (app_env('BREVO_API_KEY') !== '' && app_env('SMTP_USER') !== '') {
            return true;
        }
        return app_env('SMTP_USER') !== '' && app_env('SMTP_PASS') !== '';
    }

    /**
     * Envoie un email HTML via Webhook HTTPS (Google Apps Script), Brevo HTTPS API,
     * ou via SMTP STARTTLS (ex: smtp.gmail.com:587).
     *
     * @return array{sent: bool, error?: string}
     */
    public static function sendHtml(string $toEmail, string $subject, string $htmlBody): array
    {
        if (app_env('MAIL_WEBHOOK_URL') !== '') {
            return self::sendViaWebhook($toEmail, $subject, $htmlBody);
        }
        if (app_env('BREVO_API_KEY') !== '') {
            return self::sendViaBrevoApi($toEmail, $subject, $htmlBody);
        }

        return self::sendViaSmtp($toEmail, $subject, $htmlBody);
    }

    /**
     * Envoie un email HTML via un Web App Google Apps Script (HTTPS port 443).
     *
     * @return array{sent: bool, error?: string}
     */
    private static function sendViaWebhook(string $toEmail, string $subject, string $htmlBody): array
    {
        $url = trim(app_env('MAIL_WEBHOOK_URL', ''));
        $secret = trim(app_env('MAIL_WEBHOOK_SECRET', ''));
        $fromName = app_env('SMTP_FROM_NAME', 'Rendezvouya Santé');

        $payload = json_encode([
            'secret' => $secret,
            'to' => $toEmail,
            'subject' => $subject,
            'htmlBody' => $htmlBody,
            'fromName' => $fromName,
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return ['sent' => false, 'error' => 'Encodage JSON webhook impossible.'];
        }

        $statusCode = 0;
        $responseBody = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 15,
            ]);
            $res = curl_exec($ch);
            $curlErr = curl_error($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($res === false) {
                return ['sent' => false, 'error' => "Erreur réseau Webhook Google : {$curlErr}"];
            }
            $responseBody = (string) $res;
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => $payload,
                    'follow_location' => 1,
                    'timeout' => 15,
                    'ignore_errors' => true,
                ],
            ]);
            $res = @file_get_contents($url, false, $ctx);
            if ($res === false) {
                return ['sent' => false, 'error' => 'Connexion HTTPS Webhook Google impossible.'];
            }
            $responseBody = $res;
            $respHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : [];
            if (is_array($respHeaders) && isset($respHeaders[0]) && preg_match('/\s(\d{3})\s/', $respHeaders[0], $m)) {
                $statusCode = (int) $m[1];
            }
        }

        $decoded = json_decode($responseBody, true);
        if ($statusCode >= 200 && $statusCode < 300 && is_array($decoded) && !empty($decoded['ok'])) {
            return ['sent' => true];
        }

        return ['sent' => false, 'error' => "Webhook Google HTTP {$statusCode} : " . substr($responseBody, 0, 200)];
    }

    /**
     * Envoie un email HTML via l'API HTTPS Brevo v3 (port 443).
     *
     * @return array{sent: bool, error?: string}
     */
    private static function sendViaBrevoApi(string $toEmail, string $subject, string $htmlBody): array
    {
        $apiKey = trim(app_env('BREVO_API_KEY', ''));
        $fromEmail = trim(app_env('SMTP_FROM_EMAIL', app_env('SMTP_USER', '')));
        $fromName = app_env('SMTP_FROM_NAME', 'Rendezvouya Santé');

        if ($apiKey === '' || $fromEmail === '') {
            return ['sent' => false, 'error' => 'Brevo API non configurée (BREVO_API_KEY / SMTP_USER manquant).'];
        }

        $payload = json_encode([
            'sender' => ['name' => $fromName, 'email' => $fromEmail],
            'to' => [['email' => $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return ['sent' => false, 'error' => 'Encodage JSON email impossible.'];
        }

        $url = 'https://api.brevo.com/v3/smtp/email';
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'api-key: ' . $apiKey,
        ];

        $statusCode = 0;
        $responseBody = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
            ]);
            $res = curl_exec($ch);
            $curlErr = curl_error($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($res === false) {
                return ['sent' => false, 'error' => "Erreur réseau Brevo API : {$curlErr}"];
            }
            $responseBody = (string) $res;
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers) . "\r\n",
                    'content' => $payload,
                    'timeout' => 12,
                    'ignore_errors' => true,
                ],
            ]);
            $res = @file_get_contents($url, false, $ctx);
            if ($res === false) {
                return ['sent' => false, 'error' => 'Connexion HTTPS Brevo API impossible.'];
            }
            $responseBody = $res;
            $respHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : [];
            if (is_array($respHeaders) && isset($respHeaders[0]) && preg_match('/\s(\d{3})\s/', $respHeaders[0], $m)) {
                $statusCode = (int) $m[1];
            }
        }

        if ($statusCode >= 200 && $statusCode < 300) {
            return ['sent' => true];
        }

        return ['sent' => false, 'error' => "Brevo API HTTP {$statusCode} : {$responseBody}"];
    }

    /**
     * Envoie un email HTML via SMTP STARTTLS (ex: smtp.gmail.com:587).
     *
     * @return array{sent: bool, error?: string}
     */
    private static function sendViaSmtp(string $toEmail, string $subject, string $htmlBody): array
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
