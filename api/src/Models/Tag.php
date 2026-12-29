<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Tag
{
    public static function normalize(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    public static function findOrCreate(int $userId, string $name): int
    {
        $name = self::normalize($name);
        if ($name === '') return 0;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM tags WHERE user_id = :u AND name = :n');
        $stmt->execute([':u' => $userId, ':n' => $name]);
        $id = $stmt->fetchColumn();
        if ($id) return (int) $id;
        $stmt = $pdo->prepare('INSERT INTO tags (user_id, name) VALUES (:u, :n) RETURNING id');
        $stmt->execute([':u' => $userId, ':n' => $name]);
        return (int) $stmt->fetchColumn();
    }

    public static function listForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT id, name FROM tags WHERE user_id = :u ORDER BY name');
        $stmt->execute([':u' => $userId]);
        return $stmt->fetchAll();
    }
}