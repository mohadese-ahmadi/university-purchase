<?php
declare(strict_types=1);

use App\Core\Http\Router;

ini_set('display_errors', '0');
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    $router = new Router();
    $register = require dirname(__DIR__) . '/routes/api.php';
    $register($router);
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $router->dispatch($_SERVER['REQUEST_METHOD'], is_string($path) ? $path : '');
} catch (Throwable $error) {
    // Log the location, never credentials, submitted values or raw SQL.
    error_log(sprintf('%s code=%s in %s:%d', $error::class, $error->getCode(),
        basename($error->getFile()), $error->getLine()));
    http_response_code(500);
    echo '{"status":"error","message":"خطای داخلی سرور"}';
}
