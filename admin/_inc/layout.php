<?php
/**
 * Admin layout helpers. Every admin page starts with:
 *   require __DIR__ . '/_inc/init.php';   (signs-in check)
 *   admin_header('Title', 'menu-key');
 */
declare(strict_types=1);

function admin_menu(): array
{
    return [
        'dashboard' => ['Dashboard', 'index.php', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'orders' => ['Orders', 'orders.php', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        'products' => ['Products', 'products.php', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        'categories' => ['Categories', 'categories.php', 'M4 6h16M4 10h16M4 14h16M4 18h16'],
        'customers' => ['Customers', 'customers.php', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        'reviews' => ['Reviews', 'reviews.php', 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
        'subscribers' => ['Subscribers', 'subscribers.php', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        'settings' => ['Settings', 'settings.php', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
        'account' => ['Admin Accounts', 'account.php', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
    ];
}

function admin_header(string $title, string $active = ''): void
{
    $admin = current_admin();
    $pending = (int)db_val("SELECT COUNT(*) FROM orders WHERE status = 'Pending'");
    $storeName = setting('store_name');
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($title) ?> — <?= e($storeName) ?> Admin</title>
  <link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="48x48">
  <link rel="icon" href="<?= e(url('assets/img/favicon-32.png')) ?>" type="image/png" sizes="32x32">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="bg-ivory text-charcoal font-sans antialiased min-h-screen">
<div class="lg:flex min-h-screen">
  <aside id="admin-sidebar" class="no-print fixed lg:sticky top-0 left-0 z-40 h-screen w-64 bg-charcoal text-ivory flex-shrink-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col">
    <div class="p-5 border-b border-white/10">
      <a href="<?= e(url('admin/')) ?>" class="font-editorial text-xl font-semibold tracking-editorial block"><?= e($storeName) ?></a>
      <span class="text-[10px] uppercase tracking-widest2 text-bronze">Store Admin</span>
    </div>
    <nav class="flex-1 overflow-y-auto p-3 space-y-0.5 text-sm">
      <?php foreach (admin_menu() as $key => [$label, $href, $icon]): ?>
        <a href="<?= e(url('admin/' . $href)) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $active === $key ? 'bg-white/15 text-white font-semibold' : 'text-beige/80 hover:bg-white/10 hover:text-white' ?>">
          <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="<?= $icon ?>"/></svg>
          <span class="flex-1"><?= e($label) ?></span>
          <?php if ($key === 'orders' && $pending > 0): ?><span class="px-2 py-0.5 rounded-full bg-bronze text-[10px] font-bold text-white"><?= $pending ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="p-4 border-t border-white/10 text-xs space-y-2">
      <a href="<?= e(url()) ?>" target="_blank" rel="noopener" class="block text-beige/80 hover:text-white">View store ↗</a>
      <form method="post" action="<?= e(url('admin/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="text-rose-300 hover:text-rose-200">Sign out (<?= e($admin['username'] ?? '') ?>)</button>
      </form>
    </div>
  </aside>
  <div id="admin-overlay" class="fixed inset-0 bg-charcoal/50 z-30 hidden lg:hidden no-print"></div>

  <div class="flex-1 min-w-0">
    <header class="no-print sticky top-0 z-20 bg-ivory/95 backdrop-blur border-b border-taupe/25 px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <button type="button" data-sidebar-toggle class="lg:hidden p-2 -ml-2 rounded-lg hover:bg-beige" aria-label="Open menu">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="font-editorial text-lg sm:text-xl"><?= e($title) ?></h1>
      </div>
      <span class="text-xs text-taupe hidden sm:block">Signed in as <strong class="text-charcoal"><?= e($admin['name'] ?: $admin['username']) ?></strong></span>
    </header>
    <main class="px-4 sm:px-6 lg:px-8 py-6 max-w-7xl">
      <?php foreach (flashes() as $fl): ?>
        <div class="mb-4 p-3.5 rounded-xl text-sm border no-print <?= $fl['type'] === 'error' ? 'bg-rose-50 text-rose-900 border-rose-200' : 'bg-emerald-50 text-emerald-900 border-emerald-200' ?>"><?= e($fl['message']) ?></div>
      <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/* -------- small UI helpers -------- */

function a_input_class(): string
{
    return 'w-full px-3.5 py-2.5 rounded-lg bg-ivory border border-taupe/40 text-sm focus:outline-none focus:border-charcoal';
}

function a_btn(string $kind = 'primary'): string
{
    return [
        'primary' => 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-wider font-semibold hover:bg-bronze transition disabled:opacity-50',
        'secondary' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-beige text-charcoal text-xs uppercase tracking-wider font-semibold hover:bg-taupe/30 transition',
        'danger' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs uppercase tracking-wider font-semibold hover:bg-rose-600 hover:text-white transition',
        'small' => 'inline-flex items-center px-2.5 py-1 rounded bg-beige hover:bg-charcoal hover:text-ivory text-xs transition',
    ][$kind];
}

function a_card_open(string $extra = ''): string
{
    return '<div class="bg-softwhite rounded-xl border border-taupe/25 ' . $extra . '">';
}

/** Pagination links preserving current query parameters. */
function a_pagination(int $page, int $pages): void
{
    if ($pages <= 1) {
        return;
    }
    $q = $_GET;
    echo '<nav class="flex flex-wrap gap-1.5 mt-5 no-print" aria-label="Pagination">';
    for ($i = max(1, $page - 4); $i <= min($pages, $page + 4); $i++) {
        $q['page'] = $i;
        echo '<a href="?' . e(http_build_query($q)) . '" class="w-9 h-9 flex items-center justify-center rounded-lg text-xs font-semibold '
            . ($i === $page ? 'bg-charcoal text-ivory' : 'bg-softwhite border border-taupe/30 hover:bg-beige') . '">' . $i . '</a>';
    }
    echo '</nav>';
}
