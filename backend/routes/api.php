<?php
declare(strict_types=1);

use App\Core\Database\ConnectionFactory;
use App\Core\Http\JsonResponse;
use App\Core\Http\Router;
use App\Core\Http\Csrf;
use App\Modules\PurchaseRequest\Controllers\PurchaseRequestController;
use App\Modules\DynamicForm\Repositories\FieldDefinitionRepository;
use App\Modules\UniversityUnit\Controllers\UniversityUnitController;
use App\Modules\UniversityUnit\Repositories\UniversityUnitRepository;

return static function (Router $router): void {
    (require __DIR__ . "/account.php")($router);
    // Create a connection only when a matched endpoint needs one.
    $controller = static function (): UniversityUnitController {
        $pdo = ConnectionFactory::create();
        return new UniversityUnitController(
            new UniversityUnitRepository($pdo),
            new FieldDefinitionRepository($pdo)
        );
    };

    $router->add('GET', '/api/v1/health', static function (): void {
        JsonResponse::send(['status' => 'success', 'message' => 'Backend is running successfully.']);
    });

    $router->add('GET', '/api/v1/university-units', static function () use ($controller): void {
        $controller()->index();
    });

    $router->add('GET', '/api/v1/university-units/{id}/fields', static function (string $id) use ($controller): void {
        if (filter_var($id, FILTER_VALIDATE_INT) === false) {
            JsonResponse::error(404, 'واحد دانشگاهی پیدا نشد.');
            return;
        }
        $controller()->fields((int) $id);
    });

    $router->add('GET', '/api/v1/csrf-token', static function (): void {
        JsonResponse::send(['status' => 'success', 'data' => ['token' => Csrf::token()]]);
    });

    $router->add('POST', '/api/v1/purchase-requests', static function (): void {
        (new PurchaseRequestController())->store();
    });
};
