<?php
declare(strict_types=1);

namespace App\Modules\UniversityUnit\Controllers;

use App\Core\Http\Csrf;
use App\Core\Http\JsonResponse;
use App\Modules\Auth\Services\AuthService;
use App\Modules\UniversityUnit\Services\CreateUnit;
use InvalidArgumentException;
use PDOException;

final class CreateUnitController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly CreateUnit $service
    ) {}

    public function store(): void
    {
        $user = $this->auth->current();
        if (($user['role'] ?? '') !== 'admin') {
            JsonResponse::error($user ? 403 : 401, 'دسترسی مجاز نیست.');
            return;
        }
        if (!Csrf::valid()) {
            JsonResponse::error(403, 'نشست معتبر نیست.');
            return;
        }
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($type !== 'application/json') {
            JsonResponse::error(415, 'نوع محتوا باید JSON باشد.');
            return;
        }
        $data = json_decode(file_get_contents('php://input'), false, 16);
        if (!($data instanceof \stdClass)) {
            JsonResponse::error(400, 'ساختار درخواست معتبر نیست.');
            return;
        }
        try {
            JsonResponse::send(['status' => 'success', 'data' => $this->service->create($data)], 201);
        } catch (InvalidArgumentException $error) {
            JsonResponse::error(422, $error->getMessage());
        } catch (PDOException $error) {
            if (in_array($error->errorInfo[1] ?? null, [1062, 1050], true)) {
                JsonResponse::error(409, 'کد واحد قبلاً استفاده شده است.');
                return;
            }
            throw $error;
        }
    }
}
