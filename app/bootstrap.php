<?php
/**
 * CHINA STYLE — application bootstrap. Every PHP entry point includes this file.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');

require APP_ROOT . '/app/helpers.php';

$__cfgFile = APP_ROOT . '/config/config.php';
if (!is_file($__cfgFile)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "CHINA STYLE is not installed yet.\n");
        exit(1);
    }
    header('Location: ' . detect_base_path() . '/install/');
    exit;
}
$GLOBALS['CONFIG'] = require $__cfgFile;

date_default_timezone_set((string)config('timezone', 'Asia/Dhaka'));

$__logDir = APP_ROOT . '/storage/logs';
if (!is_dir($__logDir)) {
    @mkdir($__logDir, 0755, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $__logDir . '/php-error.log');
ini_set('display_errors', config('debug') ? '1' : '0');
error_reporting(E_ALL);

require APP_ROOT . '/app/db.php';
require APP_ROOT . '/app/security.php';
require APP_ROOT . '/app/settings.php';
require APP_ROOT . '/app/districts.php';
require APP_ROOT . '/app/catalog.php';
require APP_ROOT . '/app/orders.php';
require APP_ROOT . '/app/upload.php';
require APP_ROOT . '/app/offers.php';
require APP_ROOT . '/app/migrate.php';

// Upgrade the database automatically after new code is uploaded (adds only; never deletes data)
try {
    migrate_if_needed();
} catch (Throwable $ex) {
    error_log('migrate check failed: ' . $ex->getMessage());
}

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_secure_session();
}
