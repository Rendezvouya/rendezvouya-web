<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Classe Database — Pattern Singleton PDO (Workshop 1 + Cloud Railway/Render ready)
 * Supporte XAMPP local (localhost/rendezvouya_db) et les variables Railway (MYSQLHOST, MYSQL_URL...).
 */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $host = app_env('DB_HOST') ?: (app_env('MYSQLHOST') ?: 'localhost');
            $port = app_env('DB_PORT') ?: (app_env('MYSQLPORT') ?: '3306');
            $dbname = app_env('DB_NAME') ?: (app_env('MYSQLDATABASE') ?: 'rendezvouya_db');
            $user = app_env('DB_USER') ?: (app_env('MYSQLUSER') ?: 'root');
            $pass = getenv('DB_PASS') !== false
                ? (string) getenv('DB_PASS')
                : (getenv('MYSQLPASSWORD') !== false ? (string) getenv('MYSQLPASSWORD') : '');

            $mysqlUrl = app_env('MYSQL_URL') ?: app_env('DATABASE_URL');
            if ($mysqlUrl !== '' && str_starts_with($mysqlUrl, 'mysql://')) {
                $parts = parse_url($mysqlUrl);
                if (is_array($parts)) {
                    $host = (string) ($parts['host'] ?? $host);
                    $port = (string) ($parts['port'] ?? $port);
                    $user = (string) ($parts['user'] ?? $user);
                    $pass = (string) ($parts['pass'] ?? $pass);
                    if (!empty($parts['path'])) {
                        $dbname = ltrim((string) $parts['path'], '/');
                    }
                }
            }

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

            try {
                self::$pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Erreur de connexion PDO : ' . $e->getMessage());
                http_response_code(500);
                exit('Erreur de connexion à la base de données. Vérifiez que MySQL est démarré et configuré.');
            }
        }

        return self::$pdo;
    }
}
