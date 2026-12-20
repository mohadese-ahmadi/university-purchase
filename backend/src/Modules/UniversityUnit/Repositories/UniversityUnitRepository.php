<?php
declare(strict_types=1);

namespace App\Modules\UniversityUnit\Repositories;

use PDO;

final class UniversityUnitRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function activeUnits(): array
    {
        return $this->pdo->query(
            "SELECT id, code, title FROM university_units
             WHERE is_active = 1 AND schema_status = 'ready' ORDER BY id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isAvailable(int $id): bool
    {
        $query = $this->pdo->prepare(
            "SELECT 1 FROM university_units
             WHERE id = :id AND is_active = 1 AND schema_status = 'ready'"
        );
        $query->execute(['id' => $id]);
        return $query->fetchColumn() !== false;
    }

    // Lock the current definition while the purchase transaction is open.
    public function currentTable(int $unit): ?string
    {
        $query = $this->pdo->prepare(
            "SELECT detail_table_name FROM university_units
             WHERE id = ? AND is_active = 1 AND schema_status = 'ready' FOR SHARE"
        );
        $query->execute([$unit]);
        $table = $query->fetchColumn();
        return $table === false ? null : $table;
    }
}
