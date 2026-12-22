<?php
declare(strict_types=1);

use App\Core\Database\ConnectionFactory;
use App\Core\Http\Router;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Auth\Repositories\UserRepository;
use App\Modules\Auth\Services\AuthService;

return static function (Router $router): void {
    $controller = static fn() => new AuthController(new AuthService(new UserRepository(ConnectionFactory::create())));
    $router->add('GET', '/api/v1/auth/me', static fn() => $controller()->me());
    $router->add('POST', '/api/v1/auth/login', static fn() => $controller()->authenticate());
    $router->add('POST', '/api/v1/auth/setup', static fn() => $controller()->authenticate(true));
    $router->add('POST', '/api/v1/auth/logout', static fn() => $controller()->logout());
};
