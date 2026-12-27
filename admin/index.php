<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$k = db_one("SELECT
    (SELECT COUNT(*) FROM products) AS products_total,
    (SELECT COUNT(*) FROM products WHERE is_published = 1) AS products_active,
    (SELECT COUNT(*) FROM products WHERE is_sample = 1) AS products_sample,
    (SELECT COUNT(*) FROM orders) AS orders_total,
    (SELECT COUNT(*) FROM orders WHERE created_at >= CURDATE()) AS orders_today,
    (SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at >= CURDATE() AND status NOT IN ('Cancelled','Returned')) AS value_today,
    (SELECT COUNT(*) FROM orders WHERE status = 'Pending') AS pending,
    (SELECT COUNT(*) FROM orders WHERE status = 'Confirmed') AS confirmed,
    (SELECT COUNT(*) FROM orders WHERE status IN ('Processing','Packed','Shipped')) AS in_progress,
    (SELECT COUNT(*) FROM orders WHERE status = 'Delivered') AS delivered,
    (SELECT COUNT(*) FROM orders WHERE status = 'Cancelled') AS cancelled,
    (SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'Delivered') AS sales_completed,
    (SELECT COUNT(*) FROM customers) AS customers");
$recent = db_all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');
$best = db_all("SELECT oi.product_id, oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue, p.main_image, p.stock
    FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id
    WHERE o.status NOT IN ('Cancelled','Returned') GROUP BY oi.product_id, oi.product_name, p.main_image, p.stock ORDER BY qty DESC LIMIT 6");
$lowStock = db_all("SELECT id, name, sku, stock, stock_status FROM products WHERE is_published = 1 AND (stock <= 5 OR stock_status = 'out_of_stock') ORDER BY stock ASC LIMIT 8");

$todo = [];
if (setting('whatsapp') === '') {
    $todo[] = ['Add your WhatsApp number so customers can contact you', 'settings.php'];
}
if (setting('contact_phone') === '') {
    $todo[] = ['Add your contact phone number', 'settings.php'];
}
if ((int)$k['products_sample'] > 0) {
    $todo[] = [(int)$k['products_sample'] . ' sample products are still in your shop — replace them with your real products', 'products.php?filter=sample'];
}
if (!is_https()) {
    $todo[] = ['Your admin panel is not using https:// — turn on SSL in cPanel (SSL/TLS Status → AutoSSL)', ''];
}
if (is_dir(APP_ROOT . '/install')) {
    $todo[] = ['Delete the /install folder from your server (cPanel → File Manager)', ''];
}

admin_header('Dashboard', 'dashboard');
$tile = fn($label, $value, $color = 'text-charcoal', $href = '') =>
    ($href ? '<a href="' . e($href) . '" class="block hover:shadow-sm transition ' : '<div class="') . 'p-4 rounded-xl bg-softwhite border border-taupe/25">'
    . '<span class="text-[11px] uppercase tracking-wider text-taupe block">' . e($label) . '</span>'
    . '<span class="text-2xl font-bold mt-1 block ' . $color . '">' . e($value) . '</span>' . ($href ? '</a>' : '</div>');
?>
<?php if ($todo): ?>
  <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-300 text-sm">
    <p class="font-semibold text-amber-900 mb-2">Finish setting up your shop</p>
    <ul class="space-y-1 text-amber-900">
      <?php foreach ($todo as [$t, $href]): ?>
        <li>• <?= $href ? '<a class="underline" href="' . e($href) . '">' . e($t) . '</a>' : e($t) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-3.5">
  <?= $tile("Today's Orders", $k['orders_today'], 'text-charcoal', 'orders.php?from=' . date('Y-m-d')) ?>
  <?= $tile('Pending', $k['pending'], 'text-amber-800', 'orders.php?status=Pending') ?>
  <?= $tile('Confirmed', $k['confirmed'], 'text-blue-800', 'orders.php?status=Confirmed') ?>
  <?= $tile('In Progress', $k['in_progress'], 'text-purple-800', 'orders.php') ?>
  <?= $tile('Delivered', $k['delivered'], 'text-emerald-800', 'orders.php?status=Delivered') ?>
  <?= $tile('Cancelled', $k['cancelled'], 'text-rose-800', 'orders.php?status=Cancelled') ?>
</div>
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-6">
  <div class="p-4 rounded-xl bg-charcoal text-ivory col-span-2">
    <span class="text-[11px] uppercase tracking-wider text-beige/80 block">Total Sales (Delivered Orders)</span>
    <span class="text-2xl font-bold mt-1 block"><?= money($k['sales_completed']) ?></span>
    <span class="text-[11px] text-beige/70">Today’s order value: <?= money($k['value_today']) ?></span>
  </div>
  <?= $tile('Total Orders', $k['orders_total'], 'text-charcoal', 'orders.php') ?>
  <?= $tile('Customers', $k['customers'], 'text-charcoal', 'customers.php') ?>
  <?= $tile('Total Products', $k['products_total'], 'text-charcoal', 'products.php') ?>
  <?= $tile('Active Products', $k['products_active'], 'text-emerald-800', 'products.php?filter=published') ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-8 bg-softwhite p-5 rounded-xl border border-taupe/25">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-editorial text-lg">Recent Orders</h2>
      <a href="orders.php" class="text-xs text-bronzeDark font-semibold hover:underline">All orders →</a>
    </div>
    <?php if (!$recent): ?>
      <p class="text-sm text-taupe py-6">No orders yet. When a customer checks out on the website, the order appears here instantly.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-beige text-taupe uppercase text-[10px] tracking-wider"><th class="py-2 pr-3">Order</th><th class="py-2 pr-3">Customer</th><th class="py-2 pr-3">Total</th><th class="py-2 pr-3">Status</th><th class="py-2">Date</th></tr></thead>
        <tbody class="divide-y divide-beige">
          <?php foreach ($recent as $o): ?>
          <tr class="hover:bg-ivory/70">
            <td class="py-2.5 pr-3 font-mono font-semibold"><a class="hover:underline" href="order.php?id=<?= (int)$o['id'] ?>"><?= e($o['order_number']) ?></a></td>
            <td class="py-2.5 pr-3"><?= e($o['customer_name']) ?><span class="block text-xs text-taupe"><?= e($o['customer_phone']) ?></span></td>
            <td class="py-2.5 pr-3 font-semibold"><?= money($o['total']) ?></td>
            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded text-xs font-semibold <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
            <td class="py-2.5 text-xs text-taupe whitespace-nowrap"><?= e(fmt_date($o['created_at'], 'd M, g:i A')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <div class="lg:col-span-4 space-y-6">
    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25">
      <h2 class="font-editorial text-lg mb-4">Best-Selling Products</h2>
      <?php if (!$best): ?><p class="text-sm text-taupe">Sales will appear here after your first orders.</p><?php endif; ?>
      <ul class="space-y-3">
        <?php foreach ($best as $b): ?>
        <li class="flex items-center gap-3">
          <img src="<?= e(img_url($b['main_image'], 'sm')) ?>" alt="" class="w-10 h-10 rounded-lg object-cover border border-taupe/20">
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold truncate"><?= e($b['product_name']) ?></p>
            <p class="text-[11px] text-taupe"><?= (int)$b['qty'] ?> sold • <?= money($b['revenue']) ?></p>
          </div>
          <?php if ($b['product_id']): ?><a href="product-edit.php?id=<?= (int)$b['product_id'] ?>" class="text-xs text-bronzeDark">Edit</a><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25">
      <h2 class="font-editorial text-lg mb-4">Low Stock (5 or fewer)</h2>
      <?php if (!$lowStock): ?><p class="text-sm text-taupe">All published products are well stocked.</p><?php endif; ?>
      <ul class="space-y-2 text-sm">
        <?php foreach ($lowStock as $p): ?>
        <li class="flex items-center justify-between gap-2 p-2 rounded-lg bg-ivory border border-taupe/20">
          <a href="product-edit.php?id=<?= (int)$p['id'] ?>" class="truncate hover:underline"><?= e($p['name']) ?></a>
          <span class="px-2 py-0.5 rounded text-xs font-bold <?= (int)$p['stock'] <= 0 || $p['stock_status'] === 'out_of_stock' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900' ?>"><?= $p['stock_status'] === 'out_of_stock' ? 'Out' : (int)$p['stock'] . ' left' ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php admin_footer(); ?>
