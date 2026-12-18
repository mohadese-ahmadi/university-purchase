<?php

declare(strict_types=1);

namespace App\Core\Database;

use App\Core\Config\Environment;
use PDO;

final class ConnectionFactory
{
    public static function create(): PDO
    {
        $host = Environment::get('DB_HOST');
        $port = Environment::get('DB_PORT');
        $database = Environment::get('DB_DATABASE');
        $username = Environment::get('DB_USERNAME');
        $password = Environment::get('DB_PASSWORD');

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        return new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}