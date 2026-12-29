<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

class AuthController
{
    private function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private function tooManyAttempts(string $ip, string $username): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE success = FALSE AND attempted_at > NOW() - INTERVAL '15 minutes'
             AND (ip = :ip OR username = :u)"
        );
        $stmt->execute([':ip' => $ip, ':u' => $username]);
        return (int) $stmt->fetchColumn() >= 5;
    }

    public function login(Request $request): void
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        $ip = $this->clientIp();

        if ($username === '' || $password === '') {
            Response::json(['error' => 'Missing credentials'], 422);
        }

        if ($this->tooManyAttempts($ip, $username)) {
            Response::json(['error' => 'Too many attempts'], 429);
        }

        $user = User::findByUsername($username);
        $ok = $user !== null && password_verify($password, $user['password_hash']);

        $stmt = Database::connection()->prepare(
            'INSERT INTO login_attempts (ip, username, success) VALUES (:ip, :u, :s)'
        );
        $stmt->execute([':ip' => $ip, ':u' => $username, ':s' => $ok ? 't' : 'f']);

        if (!$ok) {
            Response::json(['error' => 'Invalid credentials'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];

        Response::json(['user' => ['id' => (int) $user['id'], 'username' => $user['username'], 'role' => $user['role']]]);
    }

    public function logout(Request $request): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        Response::json(['ok' => true]);
    }

    public function me(Request $request): void
    {
        $user = User::findById((int) $_SESSION['user_id']);
        if (!$user) {
            Response::json(['error' => 'Unauthenticated'], 401);
        }
        Response::json(['user' => $user]);
    }
}