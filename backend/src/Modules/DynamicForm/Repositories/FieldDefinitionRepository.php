<?php
declare(strict_types=1);

namespace App\Modules\DynamicForm\Repositories;

use PDO;

final class FieldDefinitionRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function publicFields(int $unitId): array
    {
        $query = $this->pdo->prepare(
            "SELECT id, name, label, field_type, is_required, sort_order, validation_rules
             FROM field_definitions
             WHERE university_unit_id = :unit AND is_active = 1 AND schema_status = 'ready'
             ORDER BY sort_order, id"
        );
        $query->execute(['unit' => $unitId]);
        $fields = [];
        while ($field = $query->fetch(PDO::FETCH_ASSOC)) {
            $field['is_required'] = (bool) $field['is_required'];
            $field['validation_rules'] = json_decode($field['validation_rules'], false, 512, JSON_THROW_ON_ERROR);
            $fields[] = $field;
        }
        return $fields;
    }

    // Lock the current definition while the purchase transaction is open.
    public function currentFields(int $unit): array
    {
        $query = $this->pdo->prepare(
            "SELECT id, label, column_name, is_required, field_type, validation_rules
             FROM field_definitions
             WHERE university_unit_id = ? AND is_active = 1 AND schema_status = 'ready'
             ORDER BY sort_order, id FOR SHARE"
        );
        $query->execute([$unit]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
