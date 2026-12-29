<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Tag;

class TagController
{
    public function index(Request $request): void
    {
        $tags = Tag::listForUser((int) $_SESSION['user_id']);
        Response::json(['tags' => $tags]);
    }
}