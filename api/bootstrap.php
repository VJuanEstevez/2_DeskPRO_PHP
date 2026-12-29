<?php
declare(strict_types=1);

$root = dirname(__DIR__);

// Load .env (simple parser, no dependencies)
$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($k === '' ) continue;
        if (!array_key_exists($k, $_ENV)) {
            $_ENV[$k] = $v;
            putenv($k . '=' . $v);
        }
    }
}

require $root . '/api/config/config.php';

// Autoloader PSR-4 (App\ -> api/src/)
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/src/';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});

App\Core\Session::start();