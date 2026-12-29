<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\NoteController;
use App\Controllers\FavoriteController;
use App\Controllers\TextController;
use App\Controllers\TagController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;

$cors = new CorsMiddleware();
$cors->handle();

// Auth
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('/api/auth/me', [AuthController::class, 'me'], [AuthMiddleware::class]);

// Notes
$router->get('/api/notes', [NoteController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/notes', [NoteController::class, 'store'], [AuthMiddleware::class]);
$router->get('/api/notes/{id}', [NoteController::class, 'show'], [AuthMiddleware::class]);
$router->put('/api/notes/{id}', [NoteController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/notes/{id}', [NoteController::class, 'destroy'], [AuthMiddleware::class]);

// Favorites
$router->get('/api/favorites', [FavoriteController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/favorites', [FavoriteController::class, 'store'], [AuthMiddleware::class]);
$router->put('/api/favorites/{id}', [FavoriteController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/favorites/{id}', [FavoriteController::class, 'destroy'], [AuthMiddleware::class]);

// Texts
$router->get('/api/texts', [TextController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/texts', [TextController::class, 'store'], [AuthMiddleware::class]);
$router->put('/api/texts/{id}', [TextController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/texts/{id}', [TextController::class, 'destroy'], [AuthMiddleware::class]);

// Tags
$router->get('/api/tags', [TagController::class, 'index'], [AuthMiddleware::class]);