<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Services;

use App\Modules\PurchaseRequest\Repositories\PurchaseRepository;
use App\Modules\PurchaseRequest\Validators\InvalidRequest;
use App\Modules\PurchaseRequest\Validators\PurchaseValidator;
use App\Modules\DynamicForm\Repositories\FieldDefinitionRepository;
use App\Modules\UniversityUnit\Repositories\UniversityUnitRepository;
use PDO;
use Throwable;

final class PurchaseRequestService
{
    private readonly PurchaseRepository $requests;
    private readonly UniversityUnitRepository $units;
    private readonly FieldDefinitionRepository $definitions;

    public function __construct(
        private readonly PDO $pdo,
        private readonly PurchaseValidator $validator = new PurchaseValidator()
    ) {
        $this->requests = new PurchaseRepository($pdo);
        $this->units = new UniversityUnitRepository($pdo);
        $this->definitions = new FieldDefinitionRepository($pdo);
    }

    public function submit(\stdClass $body): int
    {
        $form = $this->validator->common($body);
        $unit = $form['university_unit_id'];
        $this->pdo->beginTransaction();
        try {
            $table = $this->units->currentTable($unit);
            if ($table === null) {
                throw new InvalidRequest(['university_unit_id' => 'واحد دانشگاهی معتبر نیست.']);
            }
            $fields = $this->definitions->currentFields($unit);
            $answers = $this->validator->answers($form['fields'], $fields);
            $id = $this->requests->insert($form);
            if ($fields) {
                $this->requests->insertDetails($table, $id, $unit, $answers);
            }
            $this->pdo->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
