<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Controllers;

use App\Core\Http\JsonResponse;
use App\Modules\Auth\Services\AuthService;
use App\Modules\PurchaseRequest\Repositories\PurchaseReadRepository;

final class AdminPurchaseController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly PurchaseReadRepository $purchases
    ) {}

    public function read(?string $id = null): void
    {
        $user = $this->auth->current();
        if (($user['role'] ?? '') !== 'admin') {
            JsonResponse::error($user ? 403 : 401, 'دسترسی مجاز نیست.');
            return;
        }
        if ($id === null) {
            $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
            if ($page === false) {
                JsonResponse::error(400, 'شماره صفحه معتبر نیست.');
                return;
            }
            $data = $this->purchases->page($page);
        } else {
            $data = filter_var($id, FILTER_VALIDATE_INT) ? $this->purchases->find((int)$id) : null;
            if ($data === null) {
                JsonResponse::error(404, 'درخواست پیدا نشد.');
                return;
            }
        }
        JsonResponse::send(['status' => 'success', 'data' => $data]);
    }
}
