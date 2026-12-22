<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Repositories;

use PDO;

final class PurchaseReadRepository
{
    private const PAGE_SIZE = 20;
    private const SUMMARY = 'SELECT p.id, p.item_title, p.quantity,
        CAST(p.approximate_unit_price AS CHAR) AS unit_price,
        UNIX_TIMESTAMP(p.created_at) AS created_at, u.title AS unit_title';
    private const SOURCE = ' FROM purchase_requests p
        JOIN university_units u ON u.id = p.university_unit_id';

    public function __construct(private readonly PDO $db) {}

    public function page(int $page): array
    {
        $query = $this->db->prepare(self::SUMMARY . self::SOURCE . ' ORDER BY p.id DESC LIMIT ? OFFSET ?');
        $query->bindValue(1, self::PAGE_SIZE + 1, PDO::PARAM_INT);
        $query->bindValue(2, ($page - 1) * self::PAGE_SIZE, PDO::PARAM_INT);
        $query->execute();
        $items = $query->fetchAll();
        $hasNext = count($items) > self::PAGE_SIZE;
        if ($hasNext) {
            array_pop($items);
        }
        return ['items' => $items, 'page' => $page, 'has_next' => $hasNext];
    }

    public function find(int $id): ?array
    {
        $query = $this->db->prepare(self::SUMMARY . ', u.id AS unit_id, u.detail_table_name'
            . self::SOURCE . ' WHERE p.id = ?');
        $query->execute([$id]);
        $item = $query->fetch();
        if (!$item) {
            return null;
        }
        $table = $item['detail_table_name'];
        unset($item['detail_table_name']);
        $item['answers'] = [];

        // Keep previously submitted values visible when a field is retired.
        $fields = $this->db->prepare('SELECT label, column_name, field_type FROM field_definitions
            WHERE university_unit_id = ? ORDER BY sort_order, id');
        $fields->execute([$item['unit_id']]);
        $definitions = $fields->fetchAll();
        if (!$definitions) {
            return $item;
        }
        if (!preg_match('/^unit_details_[a-z][a-z0-9_]{0,50}$/D', $table)) {
            throw new \LogicException('Invalid detail table');
        }
        $query = $this->db->prepare("SELECT * FROM `$table` WHERE request_id = ? AND university_unit_id = ?");
        $query->execute([$id, $item['unit_id']]);
        $row = $query->fetch();
        foreach ($definitions as $field) {
            $value = $row[$field['column_name']] ?? null;
            if ($value === null) {
                continue;
            }
            $item['answers'][] = [
                'label' => $field['label'],
                'type' => $field['field_type'],
                'value' => $field['field_type'] === 'bool' ? (bool)$value : (string)$value,
            ];
        }
        return $item;
    }
}
