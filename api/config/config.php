<?php
declare(strict_types=1);

function envv(string $key, ?string $default = null): ?string {
    $v = $_ENV[$key] ?? getenv($key);
    if ($v === false || $v === null || $v === '') return $default;
    return $v;
}

define('APP_ENV', envv('APP_ENV', 'local'));
define('APP_URL', envv('APP_URL', 'http://localhost:8000'));
define('DB_HOST', envv('DB_HOST', '127.0.0.1'));
define('DB_PORT', envv('DB_PORT', '5432'));
define('DB_NAME', envv('DB_NAME', 'deskpro'));
define('DB_USER', envv('DB_USER', 'postgres'));
define('DB_PASSWORD', envv('DB_PASSWORD', ''));
define('FRONTEND_ORIGIN', envv('FRONTEND_ORIGIN', 'http://localhost:5174'));