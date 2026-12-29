<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Tag;

class NoteController
{
    private function userId(): int { return (int) $_SESSION['user_id']; }

    private function tagsForNote(int $noteId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.name FROM tags t JOIN note_tags nt ON nt.tag_id = t.id WHERE nt.note_id = :id'
        );
        $stmt->execute([':id' => $noteId]);
        return array_column($stmt->fetchAll(), 'name');
    }

    private function syncTags(int $noteId, array $names): void
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM note_tags WHERE note_id = :id')->execute([':id' => $noteId]);
        foreach ($names as $name) {
            $tagId = Tag::findOrCreate($this->userId(), (string) $name);
            if ($tagId > 0) {
                $pdo->prepare('INSERT INTO note_tags (note_id, tag_id) VALUES (:n, :t) ON CONFLICT DO NOTHING')
                    ->execute([':n' => $noteId, ':t' => $tagId]);
            }
        }
    }

    public function index(Request $request): void
    {
        $userId = $this->userId();
        $tag = trim((string) $request->query['tag'] ?? '');
        $q = trim((string) $request->query['q'] ?? '');
        $sql = 'SELECT id, title, body, created_at, updated_at FROM notes WHERE user_id = :u';
        $params = [':u' => $userId];
        if ($q !== '') {
            $sql .= ' AND (title ILIKE :q OR body ILIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($tag !== '') {
            $sql .= ' AND id IN (SELECT nt.note_id FROM note_tags nt JOIN tags t ON t.id = nt.tag_id WHERE t.user_id = :u AND t.name = :tag)';
            $params[':tag'] = Tag::normalize($tag);
        }
        $sql .= ' ORDER BY updated_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['tags'] = $this->tagsForNote((int) $row['id']);
        }
        Response::json(['notes' => $rows]);
    }

    public function store(Request $request): void
    {
        $title = trim((string) $request->input('title', ''));
        $body = (string) $request->input('body', '');
        $tags = (array) $request->input('tags', []);
        $stmt = Database::connection()->prepare(
            'INSERT INTO notes (user_id, title, body) VALUES (:u, :t, :b) RETURNING id, title, body, created_at, updated_at'
        );
        $stmt->execute([':u' => $this->userId(), ':t' => $title, ':b' => $body]);
        $row = $stmt->fetch();
        $this->syncTags((int) $row['id'], $tags);
        $row['tags'] = $this->tagsForNote((int) $row['id']);
        Response::json(['note' => $row], 201);
    }

    public function show(Request $request, array $params): void
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, title, body, created_at, updated_at FROM notes WHERE id = :id AND user_id = :u'
        );
        $stmt->execute([':id' => (int) $params['id'], ':u' => $this->userId()]);
        $row = $stmt->fetch();
        if (!$row) Response::json(['error' => 'Not found'], 404);
        $row['tags'] = $this->tagsForNote((int) $row['id']);
        Response::json(['note' => $row]);
    }

    public function update(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $title = trim((string) $request->input('title', ''));
        $body = (string) $request->input('body', '');
        $tags = $request->input('tags', null);
        $stmt = Database::connection()->prepare(
            'UPDATE notes SET title = :t, body = :b, updated_at = NOW() WHERE id = :id AND user_id = :u
             RETURNING id, title, body, created_at, updated_at'
        );
        $stmt->execute([':t' => $title, ':b' => $body, ':id' => $id, ':u' => $this->userId()]);
        $row = $stmt->fetch();
        if (!$row) Response::json(['error' => 'Not found'], 404);
        if (is_array($tags)) $this->syncTags($id, $tags);
        $row['tags'] = $this->tagsForNote($id);
        Response::json(['note' => $row]);
    }

    public function destroy(Request $request, array $params): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM notes WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => (int) $params['id'], ':u' => $this->userId()]);
        if ($stmt->rowCount() === 0) Response::json(['error' => 'Not found'], 404);
        Response::noContent();
    }
}