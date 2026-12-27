<?php
/** POST JSON checkout → creates the order. CSRF protected, rate limited, idempotent. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_post()) {
    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}
csrf_require(true);
$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    json_out(['ok' => false, 'error' => 'Invalid request'], 400);
}
if (!rate_limit('order:' . client_ip(), 15, 3600)) {
    json_out(['ok' => false, 'error' => 'Too many orders from your connection. Please contact us on WhatsApp to complete your order.'], 429);
}
$res = order_create($body);
if (!$res['ok']) {
    json_out($res, 422);
}
$o = $res['order'];
$_SESSION['just_ordered'] = $o['order_number'];
json_out([
    'ok' => true,
    'order_number' => $o['order_number'],
    'redirect' => url('order/' . $o['order_number']) . '?t=' . $o['access_token'],
]);
