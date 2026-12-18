<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'message' => 'Backend is running successfully.',
    'php_version' => PHP_VERSION,
], JSON_THROW_ON_ERROR);