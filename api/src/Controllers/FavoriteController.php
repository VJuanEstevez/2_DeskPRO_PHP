<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Tag;

class FavoriteController
{
    private function userId(): int { return (int) $_SESSION['user_id']; }

    private function tagsFor(int $id): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.name FROM tags t JOIN favorite_tags ft ON ft.tag_id = t.id WHERE ft.favorite_id = :id'
        );
        $stmt->execute([':id' => $id]);
        return array_column($stmt->fetchAll(), 'name');
    }

    private function syncTags(int $id, array $names): void
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM favorite_tags WHERE favorite_id = :id')->execute([':id' => $id]);
        foreach ($names as $name) {
            $tagId = Tag::findOrCreate($this->userId(), (string) $name);
            if ($tagId > 0) {
                $pdo->prepare('INSERT INTO favorite_tags (favorite_id, tag_id) VALUES (:f, :t) ON CONFLICT DO NOTHING')
                    ->execute([':f' => $id, ':t' => $tagId]);
            }
        }
    }

    public function index(Request $request): void
    {
        $userId = $this->userId();
        $tag = trim((string) ($request->query['tag'] ?? ''));
        $sql = 'SELECT id, name, url, host, created_at FROM favorites WHERE user_id = :u';
        $params = [':u' => $userId];
        if ($tag !== '') {
            $sql .= ' AND id IN (SELECT ft.favorite_id FROM favorite_tags ft JOIN tags t ON t.id = ft.tag_id WHERE t.user_id = :u AND t.name = :tag)';
            $params[':tag'] = Tag::normalize($tag);
        }
        $sql .= ' ORDER BY created_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) $row['tags'] = $this->tagsFor((int) $row['id']);
        Response::json(['favorites' => $rows]);
    }

    public function store(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $url = (string) $request->input('url', '');
        $host = (string) $request->input('host', '');
        $tags = (array) $request->input('tags', []);
        $stmt = Database::connection()->prepare(
            'INSERT INTO favorites (user_id, name, url, host) VALUES (:u, :n, :url, :h) RETURNING id, name, url, host, created_at'
        );
        $stmt->execute([':u' => $this->userId(), ':n' => $name, ':url' => $url, ':h' => $host]);
        $row = $stmt->fetch();
        $this->syncTags((int) $row['id'], $tags);
        $row['tags'] = $this->tagsFor((int) $row['id']);
        Response::json(['favorite' => $row], 201);
    }

    public function update(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $name = trim((string) $request->input('name', ''));
        $url = (string) $request->input('url', '');
        $host = (string) $request->input('host', '');
        $tags = $request->input('tags', null);
        $stmt = Database::connection()->prepare(
            'UPDATE favorites SET name = :n, url = :url, host = :h WHERE id = :id AND user_id = :u
             RETURNING id, name, url, host, created_at'
        );
        $stmt->execute([':n' => $name, ':url' => $url, ':h' => $host, ':id' => $id, ':u' => $this->userId()]);
        $row = $stmt->fetch();
        if (!$row) Response::json(['error' => 'Not found'], 404);
        if (is_array($tags)) $this->syncTags($id, $tags);
        $row['tags'] = $this->tagsFor($id);
        Response::json(['favorite' => $row]);
    }

    public function destroy(Request $request, array $params): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM favorites WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => (int) $params['id'], ':u' => $this->userId()]);
        if ($stmt->rowCount() === 0) Response::json(['error' => 'Not found'], 404);
        Response::noContent();
    }
}