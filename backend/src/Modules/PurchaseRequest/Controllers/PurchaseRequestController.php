<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Controllers;

use App\Core\Database\ConnectionFactory;
use App\Core\Http\Csrf;
use App\Core\Http\JsonResponse;
use App\Modules\PurchaseRequest\Services\PurchaseRequestService;
use App\Modules\PurchaseRequest\Validators\InvalidRequest;

final class PurchaseRequestController
{
    public function store(): void
    {
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($type !== 'application/json') {
            JsonResponse::error(415, 'نوع محتوا باید JSON باشد.');
            return;
        }
        if (!Csrf::valid()) {
            JsonResponse::error(403, 'نشست معتبر نیست. صفحه را دوباره بارگذاری کنید.');
            return;
        }
        try {
            $body = json_decode(file_get_contents('php://input'), false, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            JsonResponse::error(400, 'ساختار JSON نامعتبر است.');
            return;
        }
        if (!($body instanceof \stdClass)) {
            JsonResponse::error(400, 'بدنه درخواست باید یک شیء JSON باشد.');
            return;
        }
        try {
            $service = new PurchaseRequestService(ConnectionFactory::create());
            $id = $service->submit($body);
            JsonResponse::send(['status' => 'success', 'data' => ['id' => $id]], 201);
        } catch (InvalidRequest $error) {
            JsonResponse::send([
                'status' => 'error',
                'message' => $error->getMessage(),
                'errors' => $error->errors,
            ], 422);
        }
    }
}
