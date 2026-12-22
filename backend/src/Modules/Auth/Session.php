<?php
declare(strict_types=1);

namespace App\Modules\Auth;

final class Session
{
    private static function start(): void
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
    }

    public static function userId(): ?int
    {
        self::start();
        $id = ($_SESSION['expires'] ?? 0) > time() ? ($_SESSION['uid'] ?? null) : null;
        session_write_close();
        return $id;
    }

    public static function change(?int $id): void
    {
        self::start();
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Unable to renew session');
        }
        $_SESSION = $id === null ? [] : ['uid' => $id, 'expires' => time() + 3600];
        session_write_close();
    }
}
