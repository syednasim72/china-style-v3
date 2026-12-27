<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/layout.php';
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
$ADMIN = require_admin();
// Every POST in the admin panel must carry a valid CSRF token.
if (is_post()) {
    csrf_require();
}
