<?php
/** POST {items:[{product_id,variant_id,qty}], zone?: inside|outside} → server-priced cart. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_post()) {
    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}
$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    json_out(['ok' => false, 'error' => 'Invalid request'], 400);
}
$zone = (string)($body['zone'] ?? '');
if ($zone === '' && in_array((string)($body['district'] ?? ''), bd_district_list(), true)) {
    $zone = delivery_zone_for_district((string)$body['district']);
}
json_out(['ok' => true] + cart_quote($body['items'] ?? [], $zone));
