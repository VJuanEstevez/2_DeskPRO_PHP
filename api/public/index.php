<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Router;
use App\Core\Request;
use App\Core\Response;

$router = new Router();
require dirname(__DIR__) . '/config/routes.php';

$request = Request::fromGlobals();
try {
    $router->dispatch($request);
} catch (Throwable $e) {
    Response::json(['error' => 'Server error', 'detail' => APP_ENV === 'local' ? $e->getMessage() : null], 500);
}