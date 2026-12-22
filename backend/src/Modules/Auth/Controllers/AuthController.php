<?php
declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\Http\Csrf;
use App\Core\Http\JsonResponse;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Session;

final class AuthController
{
    public function __construct(private readonly AuthService $auth) {}

    public function me(): void
    {
        $user = $this->auth->current();
        $menu = ($user['role'] ?? '') === 'admin' ? [
            'units' => 'تعریف واحد دانشگاهی',
            'purchases' => 'درخواست‌های ثبت‌شده',
        ] : [];
        JsonResponse::send(['status' => 'success', 'data' => compact('user', 'menu')]);
    }

    public function logout(): void
    {
        if (!Csrf::valid()) {
            JsonResponse::error(403, 'نشست معتبر نیست.');
            return;
        }
        Session::change(null);
        JsonResponse::send(['status' => 'success']);
    }

    public function authenticate(bool $setup = false): void
    {
        if (!Csrf::valid()) {
            JsonResponse::error(403, 'نشست معتبر نیست.');
            return;
        }
        $body = json_decode(file_get_contents('php://input'), false, 8);
        $name = $body->username ?? null;
        $pass = $body->password ?? null;
        if (!is_string($name) || !is_string($pass) || strlen($name) > 320
            || $pass === '' || strlen($pass) > 72 || str_contains($pass, "\0")) {
            JsonResponse::error(422, 'نام کاربری یا رمز عبور معتبر نیست.');
            return;
        }
        if ($setup) {
            if (!preg_match('/^[a-zA-Z0-9._-]{3,48}$/D', $name) || preg_match_all('/./us', $pass) < 12) {
                JsonResponse::error(422, 'نام کاربری انگلیسی و رمز عبور حداقل ۱۲ نویسه‌ای وارد کنید.');
                return;
            }
            try {
                if (!is_string($body->code ?? null) || !$this->auth->setup($name, $pass, $body->code)) {
                    JsonResponse::error(403, 'کد معتبر نیست یا راه‌اندازی قبلاً انجام شده است.');
                    return;
                }
            } catch (\PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1062) {
                    throw $error;
                }
                JsonResponse::error(409, 'نام کاربری تکراری است.');
                return;
            }
        } elseif (!$this->auth->login($name, $pass)) {
            JsonResponse::error(401, 'نام کاربری یا رمز عبور درست نیست.');
            return;
        }
        JsonResponse::send(['status' => 'success']);
    }
}
