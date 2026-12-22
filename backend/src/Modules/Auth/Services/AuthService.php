<?php
declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Repositories\UserRepository;
use App\Modules\Auth\Session;

final class AuthService
{
    public const CODE_FILE = '/tmp/purchase-setup.sha256';

    public function __construct(private readonly UserRepository $users) {}

    public function current(): ?array
    {
        $id = Session::userId();
        return $id === null ? null : $this->users->activeUser($id);
    }

    public function login(string $username, string $password): bool
    {
        $row = $this->users->credentials($username);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        Session::change((int) $row['id']);
        return true;
    }

    public function setup(string $username, string $password, string $code): bool
    {
        $path = self::CODE_FILE;
        if (!is_file($path) || time() - filemtime($path) > 600
            || !hash_equals((string) file_get_contents($path), hash('sha256', trim($code)))) {
            return false;
        }
        $id = $this->users->createFirstAdmin($username, password_hash($password, PASSWORD_DEFAULT));
        if (!$id) {
            return false;
        }
        Session::change($id);
        return true;
    }
}
