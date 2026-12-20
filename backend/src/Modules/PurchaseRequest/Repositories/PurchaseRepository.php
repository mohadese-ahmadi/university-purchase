<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Repositories;

use PDO;

final class PurchaseRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function insert(array $form): int
    {
        $query = $this->pdo->prepare(
            'INSERT INTO purchase_requests (university_unit_id, item_title, quantity, approximate_unit_price)
             VALUES (?, ?, ?, ?)'
        );
        $query->execute([$form['university_unit_id'], $form['item_title'], $form['quantity'], $form['unit_price']]);
        return (int) $this->pdo->lastInsertId();
    }

    public function insertDetails(string $table, int $id, int $unit, array $answers): void
    {
        // Only server-side metadata can name identifiers. Bind every actual value.
        if (!preg_match('/^unit_details_[a-z][a-z0-9_]{0,50}$/D', $table)) {
            throw new \LogicException('Invalid details table');
        }
        $columns = ['request_id', 'university_unit_id'];
        foreach (array_keys($answers) as $column) {
            if (!is_string($column) || !preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $column)
                || in_array($column, $columns, true)) {
                throw new \LogicException('Invalid detail column');
            }
            $columns[] = $column;
        }
        $names = implode('`, `', $columns);
        $slots = implode(', ', array_fill(0, count($columns), '?'));
        $query = $this->pdo->prepare("INSERT INTO `$table` (`$names`) VALUES ($slots)");
        $query->execute([$id, $unit, ...array_values($answers)]);
    }
}
