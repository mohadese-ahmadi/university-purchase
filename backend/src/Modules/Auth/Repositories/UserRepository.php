<?php
declare(strict_types=1);

namespace App\Modules\Auth\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $db) {}

    public function activeUser(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, username, role FROM users WHERE id = ? AND is_active = 1');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function credentials(string $username): ?array
    {
        $query = $this->db->prepare('SELECT id, password_hash FROM users WHERE username = ? AND is_active = 1');
        $query->execute([$username]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function hasAdmin(): bool
    {
        return (bool) $this->db->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    }

    public function createFirstAdmin(string $username, string $hash): ?int
    {
        // Serialize simultaneous bootstrap requests across PHP workers.
        if (!(int) $this->db->query("SELECT GET_LOCK('purchase_first_admin', 5)")->fetchColumn()) {
            return null;
        }
        try {
            if ($this->hasAdmin()) {
                return null;
            }
            $query = $this->db->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'admin')");
            $query->execute([$username, $hash]);
            return (int) $this->db->lastInsertId();
        } finally {
            $this->db->query("SELECT RELEASE_LOCK('purchase_first_admin')");
        }
    }
}
