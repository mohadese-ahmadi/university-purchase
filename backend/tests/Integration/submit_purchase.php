<?php
declare(strict_types=1);

use App\Core\Database\ConnectionFactory;
use App\Modules\PurchaseRequest\Services\PurchaseRequestService;
use App\Modules\PurchaseRequest\Validators\InvalidRequest;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verify(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException("FAIL $test");
    }
    echo "PASS $test\n";
}

$db = ConnectionFactory::create();
// These minimal InnoDB tables shadow the persistent tables on this PDO only.
// Create all five before any INSERT. Failure must stop the test immediately.
$db->exec("CREATE TEMPORARY TABLE university_units (
    id BIGINT UNSIGNED PRIMARY KEY, code VARCHAR(32), title VARCHAR(150),
    detail_table_name VARCHAR(64), schema_status VARCHAR(16), is_active BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TEMPORARY TABLE field_definitions (
    id BIGINT UNSIGNED PRIMARY KEY, university_unit_id BIGINT UNSIGNED,
    name VARCHAR(64), label VARCHAR(150), column_name VARCHAR(64), field_type VARCHAR(16),
    is_required BOOLEAN, is_active BOOLEAN, validation_rules JSON,
    schema_status VARCHAR(16), sort_order SMALLINT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TEMPORARY TABLE purchase_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, university_unit_id BIGINT UNSIGNED,
    item_title VARCHAR(200), quantity INT UNSIGNED, approximate_unit_price BIGINT UNSIGNED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TEMPORARY TABLE unit_details_eng (
    request_id BIGINT UNSIGNED PRIMARY KEY, university_unit_id BIGINT UNSIGNED,
    project_title VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TEMPORARY TABLE unit_details_lit (
    request_id BIGINT UNSIGNED PRIMARY KEY, university_unit_id BIGINT UNSIGNED,
    meeting_number INT UNSIGNED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$db->exec("INSERT INTO university_units (id,code,title,detail_table_name,schema_status)
           VALUES (1,'eng','Engineering','unit_details_eng','ready'),
                  (2,'lit','Literature','unit_details_lit','ready'),
                  (3,'med','Medicine','unit_details_med','ready')");
$db->exec("INSERT INTO field_definitions
    (id,university_unit_id,name,label,column_name,field_type,is_required,is_active,validation_rules,schema_status)
    VALUES (2,1,'project_title','Title','project_title','text',1,1,JSON_OBJECT('max_length',255),'ready'),
           (4,2,'meeting_number','Number','meeting_number','number',1,1,JSON_OBJECT('min',1),'ready')");
$service = new PurchaseRequestService($db);
$data = (object) ['university_unit_id'=>1,'item_title'=>'لپ‌تاپ','quantity'=>2,'unit_price'=>4000,
                  'fields'=>(object)['2'=>'آزمایشگاه']];
$id = $service->submit($data);
verify($db->query("SELECT project_title FROM unit_details_eng WHERE request_id=$id")->fetchColumn() === 'آزمایشگاه', 'engineering details');
$data->university_unit_id = 2;
try {
    $service->submit($data);
    throw new RuntimeException('Unexpected cross-unit submission');
} catch (InvalidRequest $error) {
    verify(isset($error->errors['fields']), 'reject cross-unit field');
}
$data->fields = (object)['4'=>'۱۲'];
$id = $service->submit($data);
verify((int)$db->query("SELECT meeting_number FROM unit_details_lit WHERE request_id=$id")->fetchColumn() === 12, 'literature details');
$data->university_unit_id = 3;
unset($data->fields);
$service->submit($data);
$count = fn() => (int)$db->query('SELECT COUNT(*) FROM purchase_requests')->fetchColumn();
verify($count() === 3, 'unit without fields');
$data->university_unit_id = 1;
$data->fields = (object)['2'=>'Test'];
// Simulate a broken column mapping to force a failure AFTER the parent insert.
$db->exec("UPDATE field_definitions SET column_name='missing_test_column' WHERE id=2");
try {
    $service->submit($data);
    throw new RuntimeException('Expected detail INSERT failure');
} catch (PDOException $error) {
    verify($error->getCode() === '42S22' && !$db->inTransaction() && $count() === 3, 'rollback after failed details');
}
