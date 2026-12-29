<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Tag;

class TextController
{
    private function userId(): int { return (int) $_SESSION['user_id']; }

    private function tagsFor(int $id): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.name FROM tags t JOIN text_tags tt ON tt.tag_id = t.id WHERE tt.text_id = :id'
        );
        $stmt->execute([':id' => $id]);
        return array_column($stmt->fetchAll(), 'name');
    }

    private function syncTags(int $id, array $names): void
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM text_tags WHERE text_id = :id')->execute([':id' => $id]);
        foreach ($names as $name) {
            $tagId = Tag::findOrCreate($this->userId(), (string) $name);
            if ($tagId > 0) {
                $pdo->prepare('INSERT INTO text_tags (text_id, tag_id) VALUES (:t, :g) ON CONFLICT DO NOTHING')
                    ->execute([':t' => $id, ':g' => $tagId]);
            }
        }
    }

    public function index(Request $request): void
    {
        $userId = $this->userId();
        $tag = trim((string) ($request->query['tag'] ?? ''));
        $sql = 'SELECT id, theme, include_title, title, paragraphs, created_at, updated_at FROM generated_texts WHERE user_id = :u';
        $params = [':u' => $userId];
        if ($tag !== '') {
            $sql .= ' AND id IN (SELECT tt.text_id FROM text_tags tt JOIN tags t ON t.id = tt.tag_id WHERE t.user_id = :u AND t.name = :tag)';
            $params[':tag'] = Tag::normalize($tag);
        }
        $sql .= ' ORDER BY updated_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['paragraphs'] = json_decode($row['paragraphs'] ?? '[]', true) ?: [];
            $row['tags'] = $this->tagsFor((int) $row['id']);
        }
        Response::json(['texts' => $rows]);
    }

    public function store(Request $request): void
    {
        $theme = trim((string) $request->input('theme', ''));
        $includeTitle = (bool) $request->input('include_title', true);
        $title = (string) $request->input('title', '');
        $paragraphs = (array) $request->input('paragraphs', []);
        $tags = (array) $request->input('tags', []);
        $stmt = Database::connection()->prepare(
            'INSERT INTO generated_texts (user_id, theme, include_title, title, paragraphs)
             VALUES (:u, :th, :it, :ti, :p) RETURNING id, theme, include_title, title, paragraphs, created_at, updated_at'
        );
        $stmt->execute([
            ':u' => $this->userId(),
            ':th' => $theme,
            ':it' => $includeTitle ? 't' : 'f',
            ':ti' => $title,
            ':p' => json_encode($paragraphs),
        ]);
        $row = $stmt->fetch();
        $row['paragraphs'] = json_decode($row['paragraphs'] ?? '[]', true) ?: [];
        $this->syncTags((int) $row['id'], $tags);
        $row['tags'] = $this->tagsFor((int) $row['id']);
        Response::json(['text' => $row], 201);
    }

    public function update(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $theme = trim((string) $request->input('theme', ''));
        $includeTitle = (bool) $request->input('include_title', true);
        $title = (string) $request->input('title', '');
        $paragraphs = (array) $request->input('paragraphs', []);
        $tags = $request->input('tags', null);
        $stmt = Database::connection()->prepare(
            'UPDATE generated_texts SET theme = :th, include_title = :it, title = :ti, paragraphs = :p, updated_at = NOW()
             WHERE id = :id AND user_id = :u
             RETURNING id, theme, include_title, title, paragraphs, created_at, updated_at'
        );
        $stmt->execute([
            ':th' => $theme,
            ':it' => $includeTitle ? 't' : 'f',
            ':ti' => $title,
            ':p' => json_encode($paragraphs),
            ':id' => $id,
            ':u' => $this->userId(),
        ]);
        $row = $stmt->fetch();
        if (!$row) Response::json(['error' => 'Not found'], 404);
        $row['paragraphs'] = json_decode($row['paragraphs'] ?? '[]', true) ?: [];
        if (is_array($tags)) $this->syncTags($id, $tags);
        $row['tags'] = $this->tagsFor($id);
        Response::json(['text' => $row]);
    }

    public function destroy(Request $request, array $params): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM generated_texts WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => (int) $params['id'], ':u' => $this->userId()]);
        if ($stmt->rowCount() === 0) Response::json(['error' => 'Not found'], 404);
        Response::noContent();
    }
}