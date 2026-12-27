<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');

if (current_admin()) {
    redirect('admin/');
}
$error = '';
$username = '';
if (is_post()) {
    csrf_require();
    $username = mb_substr(trim((string)($_POST['username'] ?? '')), 0, 50);
    $res = admin_login($username, (string)($_POST['password'] ?? ''));
    if ($res['ok']) {
        $to = (string)($_SESSION['admin_return_to'] ?? '');
        unset($_SESSION['admin_return_to']);
        // Only allow returning to our own admin pages
        if ($to !== '' && strpos($to, base_path() . '/admin/') === 0 && strpos($to, '//') === false) {
            redirect($to);
        }
        redirect('admin/');
    }
    $error = $res['error'];
}
$storeName = setting('store_name');
$flashes = flashes();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title>Sign in — <?= e($storeName) ?> Admin</title>
  <link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="48x48">
  <link rel="icon" href="<?= e(url('assets/img/favicon-32.png')) ?>" type="image/png" sizes="32x32">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="bg-ivory text-charcoal font-sans antialiased">
<div class="min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-md bg-softwhite p-8 rounded-2xl border border-taupe/30 shadow-sm">
    <div class="text-center mb-6">
      <span class="text-[10px] uppercase tracking-widest2 text-bronze font-semibold block mb-1">Store Admin</span>
      <img src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e($storeName) ?>" class="h-24 w-auto mx-auto"><h1 class="sr-only"><?= e($storeName) ?></h1>
      <p class="text-xs text-charcoal/70 mt-1">Sign in to manage orders, products and settings.</p>
    </div>
    <?php foreach ($flashes as $fl): ?><div class="mb-4 p-3 rounded-lg text-sm bg-emerald-50 text-emerald-900 border border-emerald-200"><?= e($fl['message']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="mb-4 p-3 rounded-lg text-sm bg-rose-50 text-rose-900 border border-rose-200" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="space-y-4" data-loading-form>
      <?= csrf_field() ?>
      <label class="block text-xs uppercase tracking-wider font-medium">Username
        <input type="text" name="username" required autofocus autocomplete="username" value="<?= e($username) ?>" class="mt-1 w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm normal-case">
      </label>
      <label class="block text-xs uppercase tracking-wider font-medium">Password
        <input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm normal-case">
      </label>
      <button type="submit" class="w-full py-3.5 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest font-semibold hover:bg-bronze transition">Sign In</button>
    </form>
    <p class="text-[11px] text-taupe text-center mt-5">Forgot your password? See “Reset a lost admin password” in the README.</p>
  </div>
</div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
