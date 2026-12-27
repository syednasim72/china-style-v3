<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE c.name LIKE ? OR c.phone LIKE ? OR c.district LIKE ? OR c.area LIKE ?';
    $like = like_escape($q);
    $params = [$like, $like, $like, $like];
}
$sort = ($_GET['sort'] ?? '') === 'spent' ? 'total_spent DESC' : (($_GET['sort'] ?? '') === 'orders' ? 'order_count DESC' : 'last_order DESC');
$total = (int)db_val("SELECT COUNT(*) FROM customers c $where", $params);
$per = 40;
$pages = max(1, (int)ceil($total / $per));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows = db_all("SELECT c.*,
    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count,
    (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.status NOT IN ('Cancelled','Returned')) AS total_spent,
    (SELECT MAX(o.created_at) FROM orders o WHERE o.customer_id = c.id) AS last_order
    FROM customers c $where ORDER BY $sort LIMIT $per OFFSET " . (($page - 1) * $per), $params);
admin_header('Customers', 'customers');
?>
<form method="get" class="flex flex-wrap gap-2 mb-4">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, district…" class="px-3.5 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm w-64">
  <select name="sort" class="px-3 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm" data-autosubmit>
    <option value="">Latest order first</option>
    <option value="spent" <?= ($_GET['sort'] ?? '') === 'spent' ? 'selected' : '' ?>>Top spenders</option>
    <option value="orders" <?= ($_GET['sort'] ?? '') === 'orders' ? 'selected' : '' ?>>Most orders</option>
  </select>
  <button class="<?= a_btn('secondary') ?>">Search</button>
</form>
<p class="text-xs text-taupe mb-2"><?= $total ?> customers — a customer is created automatically from their phone number at checkout.</p>
<div class="bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead><tr class="bg-beige/70 uppercase tracking-wider text-[11px]"><th class="p-3">Customer</th><th class="p-3">Phone</th><th class="p-3">Address</th><th class="p-3">Orders</th><th class="p-3">Total spent</th><th class="p-3">Last order</th><th class="p-3"></th></tr></thead>
    <tbody class="divide-y divide-beige">
    <?php if (!$rows): ?><tr><td colspan="7" class="p-10 text-center text-taupe">No customers yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $c): ?>
      <tr class="hover:bg-ivory/70">
        <td class="p-3 font-semibold"><a href="customer.php?id=<?= (int)$c['id'] ?>" class="hover:underline"><?= e($c['name']) ?></a></td>
        <td class="p-3"><a href="tel:<?= e($c['phone']) ?>" class="hover:underline"><?= e($c['phone']) ?></a></td>
        <td class="p-3 text-xs max-w-xs"><?= e(str_limit(address_line($c), 80)) ?></td>
        <td class="p-3"><?= (int)$c['order_count'] ?></td>
        <td class="p-3 font-semibold"><?= money($c['total_spent']) ?></td>
        <td class="p-3 text-xs whitespace-nowrap"><?= e(fmt_date($c['last_order'], 'd M Y')) ?></td>
        <td class="p-3 text-right"><a href="customer.php?id=<?= (int)$c['id'] ?>" class="<?= a_btn('small') ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php a_pagination($page, $pages); ?>
<?php admin_footer(); ?>
