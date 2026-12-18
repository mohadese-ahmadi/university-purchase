<?php
declare(strict_types=1);

namespace App\Core\Http;

final class JsonResponse
{
    public static function send(array $payload, int $status = 200): void
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        http_response_code($status);
        echo $json;
    }

    public static function error(int $status, string $message): void
    {
        self::send(['status' => 'error', 'message' => $message], $status);
    }
}
