<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$c = db_one('SELECT * FROM customers WHERE id = ?', [$id]);
if (!$c) {
    flash('error', 'Customer not found.');
    redirect('admin/customers.php');
}
if (is_post()) {
    $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 120));
    $email = trim((string)($_POST['email'] ?? ''));
    if (mb_strlen($name) < 2 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        flash('error', 'Please enter a valid name and email.');
    } else {
        db_exec('UPDATE customers SET name = ?, email = ?, notes = ? WHERE id = ?', [$name, $email ?: null, trim(mb_substr((string)($_POST['notes'] ?? ''), 0, 2000)) ?: null, $id]);
        flash('success', 'Customer saved.');
    }
    redirect('admin/customer.php?id=' . $id);
}
$orders = db_all('SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count FROM orders o WHERE o.customer_id = ? ORDER BY o.id DESC', [$id]);
$spent = 0;
foreach ($orders as $o) {
    if (!in_array($o['status'], RESTOCK_STATUSES, true)) {
        $spent += (int)$o['total'];
    }
}
$ic = a_input_class();
admin_header($c['name'], 'customers');
?>
<a href="customers.php" class="text-xs uppercase tracking-wider text-taupe hover:text-charcoal">← All customers</a>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-4">
  <div class="lg:col-span-4 space-y-4">
    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25 text-sm space-y-1">
      <p class="font-editorial text-xl"><?= e($c['name']) ?></p>
      <p><a href="tel:<?= e($c['phone']) ?>" class="underline"><?= e($c['phone']) ?></a> • <a class="underline" target="_blank" rel="noopener" href="https://wa.me/88<?= e($c['phone']) ?>">WhatsApp</a></p>
      <p class="text-charcoal/80"><?= e(address_line($c)) ?></p>
      <div class="grid grid-cols-2 gap-3 pt-3">
        <div class="p-3 rounded-lg bg-ivory"><span class="text-[11px] uppercase text-taupe block">Orders</span><span class="text-xl font-bold"><?= count($orders) ?></span></div>
        <div class="p-3 rounded-lg bg-ivory"><span class="text-[11px] uppercase text-taupe block">Spent</span><span class="text-xl font-bold"><?= money($spent) ?></span></div>
      </div>
      <p class="text-xs text-taupe pt-2">Customer since <?= e(fmt_date($c['created_at'], 'd M Y')) ?></p>
    </div>
    <form method="post" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <label class="block text-xs uppercase tracking-wider font-medium">Name<input name="name" value="<?= e($c['name']) ?>" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Email<input name="email" type="email" value="<?= e((string)$c['email']) ?>" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Private notes<textarea name="notes" rows="3" class="mt-1 <?= $ic ?>" placeholder="e.g. prefers evening delivery"><?= e((string)$c['notes']) ?></textarea></label>
      <button class="<?= a_btn() ?>">Save</button>
    </form>
  </div>
  <div class="lg:col-span-8 bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
    <h2 class="font-editorial text-lg p-5 pb-2">Order history</h2>
    <table class="w-full text-sm text-left">
      <thead><tr class="uppercase tracking-wider text-[11px] text-taupe border-b border-beige"><th class="p-3">Order</th><th class="p-3">Date</th><th class="p-3">Items</th><th class="p-3">Total</th><th class="p-3">Status</th></tr></thead>
      <tbody class="divide-y divide-beige">
      <?php foreach ($orders as $o): ?>
        <tr class="hover:bg-ivory/70">
          <td class="p-3 font-mono font-semibold"><a href="order.php?id=<?= (int)$o['id'] ?>" class="hover:underline"><?= e($o['order_number']) ?></a></td>
          <td class="p-3 text-xs"><?= e(fmt_date($o['created_at'])) ?></td>
          <td class="p-3"><?= (int)$o['item_count'] ?></td>
          <td class="p-3 font-semibold"><?= money($o['total']) ?></td>
          <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-semibold <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
