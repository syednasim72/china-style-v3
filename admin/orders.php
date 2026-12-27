<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';
require __DIR__ . '/_inc/orders_filter.php';

[$whereSql, $params, $f] = orders_filter_from_request();
$total = (int)db_val("SELECT COUNT(*) FROM orders o $whereSql", $params);
$sum = (int)db_val("SELECT COALESCE(SUM(o.total),0) FROM orders o $whereSql", $params);
$per = 30;
$pages = max(1, (int)ceil($total / $per));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows = db_all("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count FROM orders o $whereSql ORDER BY o.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$counts = [];
foreach (db_all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $r) {
    $counts[$r['status']] = (int)$r['n'];
}
$exportQs = http_build_query(array_filter(['q' => $f['q'], 'status' => $f['status'], 'payment' => $f['payment'], 'from' => $f['from'], 'to' => $f['to'], 'customer' => $f['cid'] ?: '']));
admin_header('Orders', 'orders');
$ic = 'px-3 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm';
?>
<div class="flex flex-wrap gap-1.5 mb-4 text-xs">
  <a href="orders.php" class="px-3 py-1.5 rounded-full <?= $f['status'] === '' ? 'bg-charcoal text-ivory' : 'bg-softwhite border border-taupe/30' ?>">All (<?= array_sum($counts) ?>)</a>
  <?php foreach (ORDER_STATUSES as $s): ?>
    <a href="?status=<?= e($s) ?>" class="px-3 py-1.5 rounded-full <?= $f['status'] === $s ? 'bg-charcoal text-ivory' : 'bg-softwhite border border-taupe/30' ?>"><?= e($s) ?> (<?= $counts[$s] ?? 0 ?>)</a>
  <?php endforeach; ?>
</div>
<form method="get" class="bg-softwhite p-4 rounded-xl border border-taupe/25 flex flex-wrap items-end gap-3 mb-4">
  <label class="text-[11px] uppercase tracking-wider font-medium">Search<input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Order no., name or phone" class="block mt-1 w-60 <?= $ic ?>"></label>
  <label class="text-[11px] uppercase tracking-wider font-medium">Status
    <select name="status" class="block mt-1 <?= $ic ?>"><option value="">Any</option><?php foreach (ORDER_STATUSES as $s): ?><option <?= $f['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></label>
  <label class="text-[11px] uppercase tracking-wider font-medium">Payment
    <select name="payment" class="block mt-1 <?= $ic ?>"><option value="">Any</option><?php foreach (PAYMENT_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $f['payment'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="text-[11px] uppercase tracking-wider font-medium">From<input type="date" name="from" value="<?= e($f['from']) ?>" class="block mt-1 <?= $ic ?>"></label>
  <label class="text-[11px] uppercase tracking-wider font-medium">To<input type="date" name="to" value="<?= e($f['to']) ?>" class="block mt-1 <?= $ic ?>"></label>
  <?php if ($f['cid']): ?><input type="hidden" name="customer" value="<?= (int)$f['cid'] ?>"><?php endif; ?>
  <button class="<?= a_btn() ?>">Filter</button>
  <a href="orders.php" class="<?= a_btn('secondary') ?>">Clear</a>
  <a href="orders-export.php<?= $exportQs ? '?' . e($exportQs) : '' ?>" class="<?= a_btn('secondary') ?> ml-auto">⬇ Export CSV</a>
</form>
<p class="text-xs text-taupe mb-2"><?= $total ?> orders • total value <?= money($sum) ?></p>
<div class="bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead><tr class="bg-beige/70 uppercase tracking-wider text-[11px]"><th class="p-3">Order</th><th class="p-3">Date</th><th class="p-3">Customer</th><th class="p-3">District</th><th class="p-3">Items</th><th class="p-3">Total</th><th class="p-3">Payment</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
    <tbody class="divide-y divide-beige">
    <?php if (!$rows): ?><tr><td colspan="9" class="p-10 text-center text-taupe">No orders match these filters.</td></tr><?php endif; ?>
    <?php foreach ($rows as $o): ?>
      <tr class="hover:bg-ivory/70">
        <td class="p-3 font-mono font-semibold whitespace-nowrap"><a href="order.php?id=<?= (int)$o['id'] ?>" class="hover:underline"><?= e($o['order_number']) ?></a></td>
        <td class="p-3 text-xs whitespace-nowrap"><?= e(fmt_date($o['created_at'], 'd M Y')) ?><span class="block text-taupe"><?= e(fmt_date($o['created_at'], 'g:i A')) ?></span></td>
        <td class="p-3"><?= e($o['customer_name']) ?><a href="tel:<?= e($o['customer_phone']) ?>" class="block text-xs text-taupe hover:underline"><?= e($o['customer_phone']) ?></a></td>
        <td class="p-3 text-xs"><?= e($o['district']) ?></td>
        <td class="p-3 text-xs"><?= (int)$o['item_count'] ?></td>
        <td class="p-3 font-semibold whitespace-nowrap"><?= money($o['total']) ?></td>
        <td class="p-3 text-xs"><?= e($o['payment_method']) ?><span class="block text-taupe"><?= e(PAYMENT_STATUSES[$o['payment_status']] ?? '') ?></span></td>
        <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-semibold whitespace-nowrap <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
        <td class="p-3 text-right"><a href="order.php?id=<?= (int)$o['id'] ?>" class="<?= a_btn('small') ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php a_pagination($page, $pages); ?>
<?php admin_footer(); ?>
