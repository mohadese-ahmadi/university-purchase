<?php
declare(strict_types=1);

// All POSTs are deliberately invalid, so this test never needs a real purchase.
$root = 'http://nginx/api/v1';
$response = file_get_contents("$root/csrf-token");
$token = json_decode($response, true, 16, JSON_THROW_ON_ERROR)['data']['token'];
$cookie = '';
foreach ($http_response_header as $header) {
    if (preg_match('/^Set-Cookie: ([^;]+)/i', $header, $match)) {
        $cookie = $match[1];
    }
}
if (!$cookie || !$token) {
    throw new RuntimeException('Missing token or session cookie');
}
foreach ([[403,'{}',''], [400,'{',$token], [422,'{}',$token]] as [$expected,$body,$csrf]) {
    $context = stream_context_create(['http'=>[
        'method'=>'POST', 'content'=>$body, 'ignore_errors'=>true, 'timeout'=>8,
        'header'=>['Content-Type: application/json',"Cookie: $cookie","X-CSRF-Token: $csrf"],
    ]]);
    $result = file_get_contents("$root/purchase-requests", false, $context);
    if (!str_contains($http_response_header[0] ?? '', " $expected ")
        || (json_decode($result, true)['status'] ?? '') !== 'error') {
        throw new RuntimeException("Expected $expected, got " . ($http_response_header[0] ?? 'no response'));
    }
    echo "PASS POST $expected\n";
}
