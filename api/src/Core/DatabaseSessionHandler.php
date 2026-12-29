<?php
declare(strict_types=1);

namespace App\Core;

use SessionHandlerInterface;

class DatabaseSessionHandler implements SessionHandlerInterface
{
    private int $maxLifetime;

    public function __construct(int $maxLifetime = 0)
    {
        $this->maxLifetime = $maxLifetime > 0 ? $maxLifetime : (int) ini_get('session.gc_maxlifetime');
        if ($this->maxLifetime <= 0) {
            $this->maxLifetime = 1440;
        }
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $stmt = Database::connection()->prepare(
            'SELECT data FROM sessions WHERE id = :id AND last_activity >= :min'
        );
        $stmt->execute([
            ':id' => $id,
            ':min' => time() - $this->maxLifetime,
        ]);
        $value = $stmt->fetchColumn();
        return is_string($value) ? $value : '';
    }

    public function write(string $id, string $data): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO sessions (id, data, last_activity)
             VALUES (:id, :data, :t)
             ON CONFLICT (id) DO UPDATE
             SET data = EXCLUDED.data, last_activity = EXCLUDED.last_activity"
        );
        return $stmt->execute([
            ':id' => $id,
            ':data' => $data,
            ':t' => time(),
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM sessions WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc(int $maxLifetime): int
    {
        $stmt = Database::connection()->prepare('DELETE FROM sessions WHERE last_activity < :min');
        $stmt->execute([':min' => time() - $maxLifetime]);
        return (int) $stmt->rowCount();
    }
}
