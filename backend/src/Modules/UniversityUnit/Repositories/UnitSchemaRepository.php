<?php
declare(strict_types=1);

namespace App\Modules\UniversityUnit\Repositories;

use PDO;
use Throwable;

final class UnitSchemaRepository
{
    public function __construct(private readonly PDO $db) {}

    public function provision(string $code, string $title, string $table, array $fields): int
    {
        if (!preg_match('/^unit_details_[a-z]{3}$/D', $table)) {
            throw new \LogicException('Invalid table');
        }
        $columns = [];
        foreach ($fields as $field) {
            if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $field['name'])
                || !in_array($field['sqlType'], ['VARCHAR(255)', 'TEXT', 'DATE', 'BIGINT', 'BOOLEAN'], true)) {
                throw new \LogicException('Invalid column');
            }
            $columns[] = sprintf('`%s` %s NULL', $field['name'], $field['sqlType']);
        }

        $id = $this->reserve($code, $title, $table, $fields);
        // MySQL DDL commits implicitly. Only publish after successful CREATE TABLE.
        try {
            $columns[] = "CHECK (university_unit_id = $id)";
            $columns[] = 'FOREIGN KEY (request_id, university_unit_id) REFERENCES purchase_requests(id, university_unit_id)';
            $this->db->exec("CREATE TABLE `$table` (
                request_id BIGINT UNSIGNED PRIMARY KEY,
                university_unit_id BIGINT UNSIGNED NOT NULL DEFAULT $id,
                " . implode(",\n", $columns) . "
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $this->db->beginTransaction();
            $this->db->prepare("UPDATE field_definitions SET schema_status='ready', is_active=1
                WHERE university_unit_id=?")->execute([$id]);
            $this->db->prepare("UPDATE university_units SET schema_status='ready', is_active=1
                WHERE id=?")->execute([$id]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->db->prepare("UPDATE university_units SET schema_status='failed'
                WHERE id=? AND schema_status='pending'")->execute([$id]);
            throw $error;
        }
        return $id;
    }

    private function reserve(string $code, string $title, string $table, array $fields): int
    {
        $this->db->beginTransaction();
        try {
            $unit = $this->db->prepare("INSERT INTO university_units
                (code, title, detail_table_name, schema_status, is_active) VALUES (?, ?, ?, 'pending', 0)");
            $unit->execute([$code, $title, $table]);
            $id = (int) $this->db->lastInsertId();
            $insert = $this->db->prepare("INSERT INTO field_definitions
                (university_unit_id, name, label, column_name, field_type, is_required, sort_order, validation_rules)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($fields as $f) {
                $insert->execute([
                    $id, $f['name'], $f['label'], $f['name'], $f['type'], $f['required'], $f['order'],
                    json_encode((object) $f['rules'], JSON_THROW_ON_ERROR),
                ]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
