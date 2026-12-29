<?php
declare(strict_types=1);

namespace App\Core;

class Request
{
    public string $method;
    public string $path;
    public array $query;
    public array $body;

    public static function fromGlobals(): self
    {
        $r = new self();
        $r->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $r->path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $r->query = $_GET;
        $raw = file_get_contents('php://input');
        $json = json_decode($raw ?: '', true);
        $r->body = is_array($json) ? $json : $_POST;
        return $r;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }
}