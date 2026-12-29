<?php
declare(strict_types=1);

require dirname(__DIR__) . '/api/bootstrap.php';

use App\Models\User;

$options = getopt('', ['username:', 'password:', 'role::']);
$username = $options['username'] ?? null;
$password = $options['password'] ?? null;
$role = $options['role'] ?? 'user';

if (!$username || !$password) {
    fwrite(STDERR, "Uso: php bin/create-user.php --username=NAME --password=PASS [--role=user|admin]\n");
    exit(1);
}

try {
    $id = User::create($username, $password, $role);
    echo "Usuario creado: id=$id username=$username role=$role\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}