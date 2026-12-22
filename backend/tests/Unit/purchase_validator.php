<?php
declare(strict_types=1);

use App\Modules\PurchaseRequest\Validators\PurchaseValidator;
use App\Modules\PurchaseRequest\Validators\InvalidRequest;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$v = new PurchaseValidator();
function reject(callable $run, string $key): void
{
    try {
        $run();
    } catch (InvalidRequest $e) {
        if (isset($e->errors[$key])) {
            echo "PASS rejected $key\n";
            return;
        }
    }
    throw new RuntimeException("FAIL expected validation error at $key");
}
$form = ['item_title'=>'کتاب','quantity'=>1,'unit_price'=>200,'university_unit_id'=>1];
foreach ([['quantity',0],['unit_price',0],['unit_price',1.5],['item_title','  '],['fields',[]],['quantity',true]] as [$key,$bad]) {
    reject(fn() => $v->common((object) ([$key=>$bad] + $form)), $key);
}
foreach ([['text','  ','{}'],['textarea','سلام','{"max_length":3}'],['number',0,'{"min":1}'],
          ['number',4,'{"max":3}'],['date','2025-02-29','{}'],['date','2026-03-01','{"max":"2026-02-01"}']] as [$type,$bad,$rules]) {
    $def = ['id'=>1,'label'=>'test','is_required'=>1,'field_type'=>$type,'column_name'=>'value','validation_rules'=>$rules];
    reject(fn() => $v->answers([1=>$bad], [$def]), 'fields.1');
}
echo "All 12 validation checks passed.\n";

$flag = ['id'=>2, 'label'=>'flag', 'is_required'=>1, 'field_type'=>'bool',
    'column_name'=>'flag', 'validation_rules'=>'{}'];
foreach ([true, false] as $value) {
    if ($v->answers([2=>$value], [$flag]) !== ['flag'=>(int)$value]) {
        throw new RuntimeException('Incorrect boolean value');
    }
}
foreach ([null, '', 0, 1, 'true', 'false', []] as $bad) {
    reject(fn() => $v->answers([2=>$bad], [$flag]), 'fields.2');
}
$flag['is_required'] = 0;
if ($v->answers([], [$flag]) !== []) {
    throw new RuntimeException('An unanswered optional boolean must remain unset');
}
echo "Boolean validation checks passed.\n";
