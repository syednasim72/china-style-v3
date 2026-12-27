<?php
/**
 * Emergency admin password reset — no terminal needed.
 * Works ONLY while the file storage/RESET_PASSWORD exists (create it in cPanel → File Manager).
 * The file is deleted automatically after a successful reset.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$flag = APP_ROOT . '/storage/RESET_PASSWORD';
if (!is_file($flag)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}
$msg = '';
$ok = false;
if (is_post()) {
    csrf_require();
    $u = trim((string)($_POST['username'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $row = db_one('SELECT id FROM admins WHERE username = ?', [$u]);
    $problem = password_problem($pw, $u);
    if (!$row) {
        $msg = 'No admin with that username.';
    } elseif ($problem) {
        $msg = $problem;
    } elseif ($pw !== (string)($_POST['password2'] ?? '')) {
        $msg = 'The passwords do not match.';
    } else {
        db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['id']]);
        db_exec("DELETE FROM rate_limits WHERE rkey LIKE 'login:%'");
        @unlink($flag);
        $ok = true;
    }
}
$usernames = array_column(db_all('SELECT username FROM admins ORDER BY id'), 'username');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="robots" content="noindex">
<title>Reset admin password</title><link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>"></head>
<body class="bg-ivory text-charcoal font-sans">
<div class="min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-md bg-softwhite p-8 rounded-2xl border border-taupe/30 space-y-4">
    <h1 class="font-editorial text-2xl">Reset admin password</h1>
    <?php if ($ok): ?>
      <p class="text-sm p-3 rounded-lg bg-emerald-50 border border-emerald-200">Password changed. The reset file was deleted, so this page is closed again.</p>
      <a href="<?= e(url('admin/login.php')) ?>" class="inline-block px-6 py-3 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest">Sign in</a>
    <?php else: ?>
      <?php if ($msg): ?><p class="text-sm p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900"><?= e($msg) ?></p><?php endif; ?>
      <p class="text-xs text-charcoal/70">Admin usernames: <strong><?= e(implode(', ', $usernames)) ?></strong></p>
      <form method="post" class="space-y-3">
        <?= csrf_field() ?>
        <label class="block text-xs uppercase tracking-wider font-medium">Username<input name="username" required class="mt-1 w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm"></label>
        <label class="block text-xs uppercase tracking-wider font-medium">New password<input type="password" name="password" required minlength="10" class="mt-1 w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm"></label>
        <label class="block text-xs uppercase tracking-wider font-medium">Repeat<input type="password" name="password2" required minlength="10" class="mt-1 w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm"></label>
        <button class="w-full py-3.5 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest font-semibold">Set new password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
</body></html>
