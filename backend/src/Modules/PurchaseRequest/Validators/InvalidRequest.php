<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Validators;

final class InvalidRequest extends \InvalidArgumentException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct('اطلاعات فرم را بررسی کنید.');
    }
}
