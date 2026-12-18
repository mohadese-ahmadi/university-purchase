<?php
declare(strict_types=1);

namespace App\Modules\UniversityUnit\Controllers;

use App\Core\Http\JsonResponse;
use App\Modules\DynamicForm\Repositories\FieldDefinitionRepository;
use App\Modules\UniversityUnit\Repositories\UniversityUnitRepository;

final class UniversityUnitController
{
    public function __construct(
        private readonly UniversityUnitRepository $units,
        private readonly FieldDefinitionRepository $definitions
    ) {}

    public function index(): void
    {
        JsonResponse::send(['status' => 'success', 'data' => $this->units->activeUnits()]);
    }

    public function fields(int $unitId): void
    {
        if (!$this->units->isAvailable($unitId)) {
            JsonResponse::error(404, 'واحد دانشگاهی پیدا نشد.');
            return;
        }
        JsonResponse::send(['status' => 'success', 'data' => $this->definitions->publicFields($unitId)]);
    }
}
