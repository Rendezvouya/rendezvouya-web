<?php

declare(strict_types=1);

/**
 * Helper simple pour lire les variables d'environnement (Railway / Docker / Production)
 * avec repli sur config/secrets.php en local (fichier ignoré par Git).
 */
if (!function_exists('app_env')) {
    function app_env(string $key, string $default = ''): string
    {
        static $localSecrets = null;

        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }

        if ($localSecrets === null) {
            $localSecrets = [];
            $envFile = __DIR__ . '/../.env';
            if (is_file($envFile)) {
                $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($lines)) {
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                            continue;
                        }
                        [$k, $v] = explode('=', $line, 2);
                        $k = trim($k);
                        $v = trim($v, " \t\n\r\0\x0B\"'");
                        if ($k !== '' && $v !== '') {
                            $localSecrets[$k] = $v;
                        }
                    }
                }
            }
            $secretsFile = __DIR__ . '/secrets.php';
            $loaded = is_file($secretsFile) ? require $secretsFile : [];
            if (is_array($loaded)) {
                $localSecrets = array_merge($localSecrets, $loaded);
            }
        }

        if (isset($localSecrets[$key]) && $localSecrets[$key] !== '') {
            return (string) $localSecrets[$key];
        }

        return $default;
    }
}

if (!function_exists('app_base_url')) {
    function app_base_url(): string
    {
        $configured = rtrim(app_env('APP_URL', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
        return $scheme . '://' . $host . $dir;
    }
}
