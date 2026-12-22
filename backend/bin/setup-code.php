<?php
declare(strict_types=1);

use App\Core\Database\ConnectionFactory;
use App\Modules\Auth\Repositories\UserRepository;
use App\Modules\Auth\Services\AuthService;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || (new UserRepository(ConnectionFactory::create()))->hasAdmin()) {
    exit("Setup unavailable.\n");
}

$code = bin2hex(random_bytes(16));
$file = tempnam('/tmp', 'purchase-');
if (!$file || !file_put_contents($file, hash('sha256', $code))
    || !chmod($file, 0644) || !rename($file, AuthService::CODE_FILE)) {
    throw new RuntimeException('Cannot write setup code');
}
echo "Open /#setup within 10 minutes. One-time code: $code\n";
