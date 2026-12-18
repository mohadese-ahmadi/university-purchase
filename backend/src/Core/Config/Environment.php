<?php

declare(strict_types=1);

namespace App\Core\Config;

use RuntimeException;

final class Environment
{
    public static function get(string $key): string
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                "Missing environment variable: {$key}"
            );
        }

        return $value;
    }
}