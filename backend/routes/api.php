<?php
declare(strict_types=1);

use App\Core\Database\ConnectionFactory;
use App\Core\Http\Csrf;
use App\Core\Http\JsonResponse;
use App\Core\Http\Router;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Auth\Repositories\UserRepository;
use App\Modules\Auth\Services\AuthService;
use App\Modules\DynamicForm\Repositories\FieldDefinitionRepository;
use App\Modules\PurchaseRequest\Controllers\AdminPurchaseController;
use App\Modules\PurchaseRequest\Controllers\PurchaseRequestController;
use App\Modules\PurchaseRequest\Repositories\PurchaseReadRepository;
use App\Modules\UniversityUnit\Controllers\CreateUnitController;
use App\Modules\UniversityUnit\Controllers\UniversityUnitController;
use App\Modules\UniversityUnit\Repositories\UnitSchemaRepository;
use App\Modules\UniversityUnit\Repositories\UniversityUnitRepository;
use App\Modules\UniversityUnit\Services\CreateUnit;

return static function (Router $router): void {
    // Create a connection only when a matched endpoint needs one.
    $units = static function (): UniversityUnitController {
        $pdo = ConnectionFactory::create();
        return new UniversityUnitController(
            new UniversityUnitRepository($pdo),
            new FieldDefinitionRepository($pdo)
        );
    };

    // System and CSRF
    $router->add('GET', '/api/v1/health', static function (): void {
        JsonResponse::send(['status' => 'success', 'message' => 'Backend is running successfully.']);
    });
    $router->add('GET', '/api/v1/csrf-token', static function (): void {
        JsonResponse::send(['status' => 'success', 'data' => ['token' => Csrf::token()]]);
    });

    // Authentication
    $authController = static fn() => new AuthController(new AuthService(new UserRepository(ConnectionFactory::create())));
    $router->add('GET', '/api/v1/auth/me', static fn() => $authController()->me());
    $router->add('POST', '/api/v1/auth/login', static fn() => $authController()->authenticate());
    $router->add('POST', '/api/v1/auth/setup', static fn() => $authController()->authenticate(true));
    $router->add('POST', '/api/v1/auth/logout', static fn() => $authController()->logout());

    // Public university units and field definitions
    $router->add('GET', '/api/v1/university-units', static function () use ($units): void {
        $units()->index();
    });
    $router->add('GET', '/api/v1/university-units/{id}/fields', static function (string $id) use ($units): void {
        if (filter_var($id, FILTER_VALIDATE_INT) === false) {
            JsonResponse::error(404, 'واحد دانشگاهی پیدا نشد.');
            return;
        }
        $units()->fields((int) $id);
    });

    // Purchase requests
    $router->add('POST', '/api/v1/purchase-requests', static function (): void {
        (new PurchaseRequestController())->store();
    });

    // Administration
    $readPurchases = static function (?string $id = null): void {
        $db = ConnectionFactory::create();
        $controller = new AdminPurchaseController(
            new AuthService(new UserRepository($db)),
            new PurchaseReadRepository($db)
        );
        $controller->read($id);
    };
    $router->add('GET', '/api/v1/admin/purchase-requests', $readPurchases);
    $router->add('GET', '/api/v1/admin/purchase-requests/{id}', $readPurchases);

    $router->add('POST', '/api/v1/admin/units', static function (): void {
        $db = ConnectionFactory::create();
        $auth = new AuthService(new UserRepository($db));
        $service = new CreateUnit(new UnitSchemaRepository($db));
        (new CreateUnitController($auth, $service))->store();
    });
};
