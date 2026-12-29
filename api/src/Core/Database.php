<?php
declare(strict_types=1);

namespace App\Core;

class Database
{
    private static ?\PDO $pdo = null;

    public static function connection(): \PDO
    {
        if (self::$pdo instanceof \PDO) {
            return self::$pdo;
        }

        $databaseUrl = self::getDatabaseUrl();

        if ($databaseUrl !== null) {
            $parts = parse_url($databaseUrl);
            if ($parts === false || empty($parts['host']) || empty($parts['path'])) {
                throw new \RuntimeException('DATABASE_URL no tiene un formato válido.');
            }

            $host = $parts['host'];
            $port = (int) ($parts['port'] ?? 5432);
            $dbname = ltrim($parts['path'], '/');
            $user = isset($parts['user']) ? urldecode($parts['user']) : '';
            $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';

            $query = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $query);
            }

            $sslmode = $query['sslmode'] ?? 'require';
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
                $host,
                $port,
                $dbname,
                $sslmode
            );
        } else {
            $sslmode = defined('DB_SSLMODE') ? DB_SSLMODE : 'prefer';
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                $sslmode
            );
            $user = DB_USER;
            $pass = DB_PASSWORD;
        }

        self::$pdo = new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$pdo;
    }

    private static function getDatabaseUrl(): ?string
    {
        if (defined('DATABASE_URL') && is_string(DATABASE_URL) && trim(DATABASE_URL) !== '') {
            return trim(DATABASE_URL);
        }

        $url = $_ENV['DATABASE_URL'] ?? $_SERVER['DATABASE_URL'] ?? getenv('DATABASE_URL');
        if (is_string($url) && trim($url) !== '') {
            return trim($url);
        }

        return null;
    }
}
