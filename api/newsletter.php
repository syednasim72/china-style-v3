<?php
/** POST {email} → newsletter subscription. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_post()) {
    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}
csrf_require(true);
$body = json_decode((string)file_get_contents('php://input'), true) ?: [];
if (!empty($body['website'])) { // honeypot
    json_out(['ok' => true, 'message' => 'Thank you for subscribing!']);
}
$email = strtolower(trim((string)($body['email'] ?? '')));
if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
}
if (!rate_limit('news:' . client_ip(), 10, 3600)) {
    json_out(['ok' => false, 'error' => 'Too many attempts. Please try again later.'], 429);
}
db_exec('INSERT IGNORE INTO newsletter_subscribers (email, ip_address) VALUES (?, ?)', [$email, client_ip()]);
json_out(['ok' => true, 'message' => 'Thank you for subscribing to ' . setting('store_name') . ' updates!']);
