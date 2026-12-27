<?php
/**
 * CHINA STYLE — one-time installation wizard.
 * Locks itself automatically once config/config.php exists.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');
require APP_ROOT . '/app/helpers.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$GLOBALS['CONFIG'] = ['base_path' => detect_base_path()];
$configFile = APP_ROOT . '/config/config.php';

session_name('CSINSTALL');
session_start();
if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

$installed = is_file($configFile);
$errors = [];
$done = null;

$checks = [
    'PHP 8.1 or newer' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'PDO MySQL extension' => extension_loaded('pdo_mysql'),
    'GD image extension (with JPEG/PNG)' => extension_loaded('gd'),
    'Fileinfo extension' => extension_loaded('fileinfo'),
    'Mbstring extension' => extension_loaded('mbstring'),
    'config/ folder is writable' => is_writable(APP_ROOT . '/config'),
    'uploads/ folder is writable' => is_writable(APP_ROOT . '/uploads'),
    'storage/ folder is writable' => is_writable(APP_ROOT . '/storage'),
];
$checksOk = !in_array(false, $checks, true);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$guessUrl = $scheme . '://' . preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) . detect_base_path();

$f = [
    'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'db_pass' => '',
    'site_url' => $guessUrl, 'admin_user' => '', 'admin_name' => '', 'admin_email' => '', 'sample' => '1',
];

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $v) {
        $f[$k] = trim((string)($_POST[$k] ?? ($k === 'sample' ? '' : $v)));
    }
    $f['db_pass'] = (string)($_POST['db_pass'] ?? '');
    $pass = (string)($_POST['admin_pass'] ?? '');
    $pass2 = (string)($_POST['admin_pass2'] ?? '');

    if (!hash_equals($_SESSION['install_csrf'], (string)($_POST['_csrf'] ?? ''))) {
        $errors[] = 'Form expired. Please submit again.';
    }
    if (!$checksOk) {
        $errors[] = 'Please fix the server requirements first.';
    }
    if ($f['db_name'] === '' || $f['db_user'] === '') {
        $errors[] = 'Database name and database user are required.';
    }
    if (!preg_match('#^https?://[^\s/]+(/[^\s]*)?$#', $f['site_url'])) {
        $errors[] = 'Site address must start with http:// or https://';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $f['admin_user'])) {
        $errors[] = 'Admin username must be 3–50 letters, numbers, dots, dashes or underscores.';
    }
    if (in_array(strtolower($f['admin_user']), ['admin', 'administrator', 'root', 'chinastyle'], true)) {
        $errors[] = 'Please choose a less guessable admin username than "' . $f['admin_user'] . '".';
    }
    if ($f['admin_email'] !== '' && !filter_var($f['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Admin email is not valid.';
    }
    if (strlen($pass) < 10 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        $errors[] = 'Admin password must be at least 10 characters and contain letters and numbers.';
    } elseif ($pass !== $pass2) {
        $errors[] = 'The two admin passwords do not match.';
    } elseif (strtolower($pass) === 'admin@chinastyle2026') {
        $errors[] = 'That password was published in the old demo. Please choose a new one.';
    }

    $pdo = null;
    if (!$errors) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $f['db_host'], (int)$f['db_port'], $f['db_name']),
                $f['db_user'],
                $f['db_pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $ex) {
            $errors[] = 'Could not connect to the database: ' . $ex->getMessage() . ' — check the name, user, password and that the user is added to the database with ALL PRIVILEGES.';
        }
    }
    if (!$errors && $pdo) {
        try {
            $hasAdmins = false;
            try {
                $hasAdmins = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
            } catch (PDOException $ex) {
                $hasAdmins = false;
            }
            if ($hasAdmins) {
                throw new RuntimeException('This database already contains a CHINA STYLE installation. Use an empty database, or restore config/config.php from your backup.');
            }
            $sql = (string)file_get_contents(__DIR__ . '/schema.sql');
            $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';
            foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
                if (trim($stmt) !== '') {
                    $pdo->exec($stmt);
                }
            }
            $st = $pdo->prepare('INSERT INTO admins (username, name, email, password_hash) VALUES (?, ?, ?, ?)');
            $st->execute([$f['admin_user'], $f['admin_name'] ?: $f['admin_user'], $f['admin_email'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);

            $samples = 0;
            if ($f['sample'] === '1') {
                require __DIR__ . '/sample-data.php';
                $samples = install_sample_data($pdo);
            }

            $siteUrl = rtrim($f['site_url'], '/');
            $basePath = rtrim((string)(parse_url($siteUrl, PHP_URL_PATH) ?? ''), '/');
            $config = [
                'db' => ['host' => $f['db_host'], 'port' => (int)$f['db_port'], 'name' => $f['db_name'], 'user' => $f['db_user'], 'pass' => $f['db_pass']],
                'site_url' => $siteUrl,
                'base_path' => $basePath,
                'timezone' => 'Asia/Dhaka',
                'debug' => false,
                'installed_at' => date('c'),
            ];
            $php = "<?php\n// Generated by the CHINA STYLE installer on " . date('Y-m-d H:i') . ". Keep this file private.\nreturn " . var_export($config, true) . ";\n";
            if (@file_put_contents($configFile, $php, LOCK_EX) === false) {
                throw new RuntimeException('Could not write config/config.php. Make the config folder writable (755) and try again.');
            }
            @chmod($configFile, 0640);
            @file_put_contents(APP_ROOT . '/storage/installed.lock', date('c'));
            $done = ['samples' => $samples, 'site' => $siteUrl, 'base' => $basePath];
            $installed = true;
            unset($_SESSION['install_csrf']);
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Install CHINA STYLE</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="bg-ivory text-charcoal font-sans antialiased">
<div class="max-w-2xl mx-auto px-4 py-10">
  <div class="text-center mb-8">
    <p class="font-editorial text-3xl font-semibold tracking-editorial">CHINA STYLE</p>
    <p class="text-[11px] uppercase tracking-widest2 text-taupe mt-1">Installation Wizard</p>
  </div>

<?php if ($done): ?>
  <div class="bg-softwhite border border-taupe/30 rounded-2xl p-8 space-y-4">
    <h1 class="font-editorial text-2xl">Installation complete ✓</h1>
    <p class="text-sm">The database was created and your admin account is ready.<?= $done['samples'] ? ' ' . (int)$done['samples'] . ' sample products were added — they are labelled “Sample” in the admin panel and can be deleted with one click.' : '' ?></p>
    <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-sm">
      <p class="font-semibold">Important — finish securing your shop:</p>
      <ol class="list-decimal ml-5 mt-1 space-y-1">
        <li>Delete the <code>install</code> folder in cPanel → File Manager (the installer is already locked, but deleting it is safest).</li>
        <li>Sign in to the admin panel and fill in Settings (WhatsApp number, phone, delivery charges).</li>
        <li>Turn on SSL (cPanel → SSL/TLS Status → AutoSSL) so the site opens with https://.</li>
      </ol>
    </div>
    <div class="flex flex-wrap gap-3 pt-2">
      <a href="<?= $h($done['base']) ?>/admin/" class="px-6 py-3 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest font-semibold">Open Admin Panel</a>
      <a href="<?= $h($done['base']) ?>/" class="px-6 py-3 rounded-lg bg-beige text-charcoal text-xs uppercase tracking-widest font-semibold">View Store</a>
    </div>
  </div>
<?php elseif ($installed): ?>
  <div class="bg-softwhite border border-taupe/30 rounded-2xl p-8 space-y-3">
    <h1 class="font-editorial text-2xl">Installer locked</h1>
    <p class="text-sm">CHINA STYLE is already installed. For security the installer cannot run again. Please delete the <code>install</code> folder from your server.</p>
    <p class="text-sm text-charcoal/70">To reinstall from scratch, delete <code>config/config.php</code> and use an empty database.</p>
  </div>
<?php else: ?>
  <div class="bg-softwhite border border-taupe/30 rounded-2xl p-6 mb-6">
    <h2 class="font-editorial text-xl mb-3">1. Server check</h2>
    <ul class="text-sm space-y-1">
      <?php foreach ($checks as $label => $ok): ?>
        <li class="flex justify-between"><span><?= $h($label) ?></span><span class="font-semibold <?= $ok ? 'text-emerald-700' : 'text-rose-700' ?>"><?= $ok ? 'OK' : 'Missing' ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$checksOk): ?><p class="text-xs text-rose-700 mt-3">Fix the missing items in cPanel → Select PHP Version (extensions) or File Manager → Permissions (folders 755), then reload this page.</p><?php endif; ?>
  </div>

  <?php if ($errors): ?>
    <div class="p-4 mb-6 rounded-xl bg-rose-50 border border-rose-300 text-sm text-rose-900 space-y-1">
      <?php foreach ($errors as $err): ?><p>• <?= $h($err) ?></p><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="bg-softwhite border border-taupe/30 rounded-2xl p-6 space-y-6" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= $h($_SESSION['install_csrf']) ?>">
    <div>
      <h2 class="font-editorial text-xl mb-1">2. Database</h2>
      <p class="text-xs text-charcoal/70 mb-3">Create these first in cPanel → MySQL® Databases. cPanel adds your account prefix (e.g. <code>cpuser_chinastyle</code>) — enter the full names.</p>
      <div class="grid sm:grid-cols-2 gap-3 text-sm">
        <label class="block">Database host<input name="db_host" value="<?= $h($f['db_host']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Port<input name="db_port" value="<?= $h($f['db_port']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Database name<input name="db_name" required value="<?= $h($f['db_name']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Database user<input name="db_user" required value="<?= $h($f['db_user']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block sm:col-span-2">Database password<input type="password" name="db_pass" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
      </div>
    </div>
    <div>
      <h2 class="font-editorial text-xl mb-1">3. Website address</h2>
      <label class="block text-sm">Site URL (no trailing slash)<input name="site_url" required value="<?= $h($f['site_url']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
      <p class="text-xs text-charcoal/70 mt-1">Example: https://chinastylebd.com — or https://chinastylebd.com/shop if you uploaded into a sub-folder.</p>
    </div>
    <div>
      <h2 class="font-editorial text-xl mb-1">4. Your admin account</h2>
      <div class="grid sm:grid-cols-2 gap-3 text-sm">
        <label class="block">Username<input name="admin_user" required value="<?= $h($f['admin_user']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Your name<input name="admin_name" value="<?= $h($f['admin_name']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block sm:col-span-2">Email (optional)<input type="email" name="admin_email" value="<?= $h($f['admin_email']) ?>" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Password (10+ characters, letters &amp; numbers)<input type="password" name="admin_pass" required minlength="10" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
        <label class="block">Repeat password<input type="password" name="admin_pass2" required minlength="10" class="mt-1 w-full px-3 py-2 rounded-lg bg-ivory border border-taupe/40"></label>
      </div>
    </div>
    <label class="flex items-start gap-2 text-sm">
      <input type="checkbox" name="sample" value="1" <?= $f['sample'] === '1' ? 'checked' : '' ?> class="mt-1 accent-charcoal">
      <span>Add the 14 sample products from the original design so you can test the store. They are clearly labelled “Sample” in the admin panel and can be deleted with one click.</span>
    </label>
    <button type="submit" <?= $checksOk ? '' : 'disabled' ?> class="w-full py-4 rounded-xl bg-charcoal text-ivory text-xs uppercase tracking-widest font-semibold hover:bg-bronze transition disabled:opacity-40">Install CHINA STYLE</button>
  </form>
<?php endif; ?>
</div>
</body>
</html>
