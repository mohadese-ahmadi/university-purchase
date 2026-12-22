<?php
declare(strict_types=1);

// Run inside the PHP container against the seeded development database.
function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function request(string $path, int $expected, string $method = 'GET'): array
{
    $context = stream_context_create(['http' => [
        'method' => $method, 'ignore_errors' => true, 'timeout' => 8,
        'follow_location' => 0,
    ]]);
    $body = file_get_contents('http://nginx/api/v1' . $path, false, $context);
    $line = $http_response_header[0] ?? 'No response';
    check($body !== false && str_contains($line, " $expected "), "$method $path expected $expected, got $line");
    $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    check(($payload['status'] ?? '') === ($expected === 200 ? 'success' : 'error'), "Unexpected payload for $path");
    if ($expected === 405) {
        check(in_array('allow: get', array_map('strtolower', $http_response_header), true), 'Missing Allow header');
    }
    echo "PASS $method $path ($expected)\n";
    return $payload;
}

request('/health', 200);
$units = request('/university-units', 200)['data'];
$byCode = array_column($units, 'id', 'code');
foreach ([
    'eng' => ['department_name', 'project_title', 'approval_date'],
    'lit' => ['meeting_number', 'meeting_date', 'description'],
] as $code => $names) {
    check(isset($byCode[$code]), "Missing $code");
    $fields = request('/university-units/' . $byCode[$code] . '/fields', 200)['data'];
    check(array_column($fields, 'name') === $names, "Incorrect $code field order");
    foreach ($fields as $field) {
        check($field['is_required'] === true && !isset($field['column_name']), 'Incorrect field metadata');
    }
}
request('/university-units/999999999/fields', 404);
request('/unknown', 404);
request('/university-units', 405, 'POST');
request("/admin/purchase-requests", 401);
request("/admin/purchase-requests/1", 401);
echo "All 9 API checks passed.\n";
