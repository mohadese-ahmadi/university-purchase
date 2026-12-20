<?php
declare(strict_types=1);

namespace App\Core\Http;

final class Csrf
{
    public static function token(): string
    {
        if (!session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ])) {
            throw new \RuntimeException('Session unavailable');
        }
        $token = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        session_write_close();
        return $token;
    }

    public static function valid(): bool
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $sent !== '' && hash_equals(self::token(), $sent);
    }
}
