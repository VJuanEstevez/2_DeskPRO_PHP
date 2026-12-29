<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;

class AuthMiddleware
{
    public function handle(): void
    {
        if (empty($_SESSION['user_id'])) {
            Response::json(['error' => 'Unauthenticated'], 401);
        }
    }
}