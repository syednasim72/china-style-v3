<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$order = db_one('SELECT * FROM orders WHERE id = ?', [$id]);
if (!$order) {
    flash('error', 'Order not found.');
    redirect('admin/orders.php');
}
$adminId = (int)$ADMIN['id'];

if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'status') {
        $res = order_change_status($id, (string)($_POST['status'] ?? ''), $adminId, trim(mb_substr((string)($_POST['note'] ?? ''), 0, 200)));
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? (!empty($res['unchanged']) ? 'Status unchanged.' : 'Order status updated.') : $res['error']);
    } elseif ($action === 'payment') {
        $ps = (string)($_POST['payment_status'] ?? '');
        if (array_key_exists($ps, PAYMENT_STATUSES)) {
            $trx = strtoupper(trim(mb_substr((string)($_POST['payment_trx_id'] ?? ''), 0, 60)));
            db_exec('UPDATE orders SET payment_status = ?, payment_trx_id = ? WHERE id = ?', [$ps, $trx !== '' ? $trx : null, $id]);
            db_exec('INSERT INTO order_notes (order_id, admin_id, note) VALUES (?, ?, ?)', [$id, $adminId, 'Payment status set to ' . PAYMENT_STATUSES[$ps] . ($trx ? ' (TrxID ' . $trx . ')' : '')]);
            flash('success', 'Payment updated.');
        }
    } elseif ($action === 'note') {
        $note = trim(mb_substr((string)($_POST['note'] ?? ''), 0, 2000));
        if ($note !== '') {
            db_exec('INSERT INTO order_notes (order_id, admin_id, note) VALUES (?, ?, ?)', [$id, $adminId, $note]);
            flash('success', 'Note added.');
        }
    } elseif ($action === 'details') {
        $errs = [];
        $name = trim(mb_substr((string)($_POST['customer_name'] ?? ''), 0, 120));
        $phone = normalize_bd_phone((string)($_POST['customer_phone'] ?? ''));
        $district = (string)($_POST['district'] ?? '');
        $area = trim(mb_substr((string)($_POST['area'] ?? ''), 0, 120));
        $address = trim(mb_substr((string)($_POST['address'] ?? ''), 0, 500));
        $instr = trim(mb_substr((string)($_POST['delivery_instructions'] ?? ''), 0, 500));
        $fee = (string)($_POST['delivery_fee'] ?? '');
        $discount = (string)($_POST['discount'] ?? '0');
        if (mb_strlen($name) < 2) {
            $errs[] = 'Customer name is required.';
        }
        if ($phone === '') {
            $errs[] = 'Phone must be a valid 11-digit number.';
        }
        $validAreas = array_merge(array_values(delivery_area_options()), bd_district_list());
        if (!in_array($district, $validAreas, true)) {
            $errs[] = 'Choose a valid delivery area.';
        }
        if (!ctype_digit($fee) || !ctype_digit($discount)) {
            $errs[] = 'Delivery charge and discount must be whole numbers.';
        } elseif ((int)$discount > (int)$order['subtotal'] + (int)$fee) {
            $errs[] = 'Discount cannot be more than the order amount.';
        }
        if ($errs) {
            flash('error', implode(' ', $errs));
        } else {
            $total = max(0, (int)$order['subtotal'] + (int)$fee - (int)$discount);
            db_exec('UPDATE orders SET customer_name=?, customer_phone=?, district=?, area=?, address=?, delivery_instructions=?, delivery_zone=?, delivery_fee=?, discount=?, total=? WHERE id=?',
                [$name, $phone, $district, $area, $address, $instr !== '' ? $instr : null, delivery_zone_for_area($district), (int)$fee, (int)$discount, $total, $id]);
            db_exec('INSERT INTO order_notes (order_id, admin_id, note) VALUES (?, ?, ?)', [$id, $adminId, 'Order details edited (total now ' . money($total) . ')']);
            flash('success', 'Order details saved. New total: ' . money($total) . '.');
        }
    }
    redirect('admin/order.php?id=' . $id);
}

$items = order_items($id);
$history = order_history($id);
$notes = db_all('SELECT n.*, a.name AS admin_name, a.username FROM order_notes n LEFT JOIN admins a ON a.id = n.admin_id WHERE n.order_id = ? ORDER BY n.id DESC', [$id]);
$customerOrders = $order['customer_id'] ? (int)db_val('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$order['customer_id']]) : 1;
$S = settings_all();
$ic = a_input_class();
admin_header('Order ' . $order['order_number'], 'orders');
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5 no-print">
  <a href="orders.php" class="text-xs uppercase tracking-wider text-taupe hover:text-charcoal">← All orders</a>
  <div class="flex flex-wrap gap-2">
    <a href="tel:<?= e($order['customer_phone']) ?>" class="<?= a_btn('secondary') ?>">Call customer</a>
    <?php $wa = 'https://wa.me/88' . $order['customer_phone'] . '?text=' . rawurlencode('Assalamu Alaikum ' . $order['customer_name'] . ', this is ' . $S['store_name'] . ' about your order ' . $order['order_number'] . ' (' . money($order['total']) . ').'); ?>
    <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="<?= a_btn('secondary') ?>">WhatsApp</a>
    <button type="button" onclick="window.print()" class="<?= a_btn() ?>">Print invoice</button>
  </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
  <!-- Invoice / details (printable) -->
  <div class="xl:col-span-8 space-y-6">
    <div class="bg-softwhite p-6 rounded-xl border border-taupe/25 print:border-0 print:p-0">
      <div class="flex flex-wrap justify-between gap-4 pb-5 border-b border-beige">
        <div>
          <p class="font-editorial text-2xl"><?= e($S['store_name']) ?></p>
          <p class="text-xs text-taupe"><?= e(parse_url(abs_url(), PHP_URL_HOST) ?: '') ?><?= $S['contact_phone'] ? ' • ' . e($S['contact_phone']) : '' ?></p>
        </div>
        <div class="text-right">
          <p class="text-[11px] uppercase tracking-widest text-taupe">Invoice / Order</p>
          <p class="font-mono text-xl font-bold"><?= e($order['order_number']) ?></p>
          <p class="text-xs text-taupe"><?= e(fmt_date($order['created_at'])) ?></p>
          <span class="inline-block mt-1 px-2.5 py-0.5 rounded text-xs font-semibold <?= status_badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>
      </div>
      <div class="grid sm:grid-cols-2 gap-6 py-5 border-b border-beige text-sm">
        <div>
          <p class="text-[11px] uppercase tracking-wider text-taupe font-semibold mb-1">Deliver to</p>
          <p class="font-semibold"><?= e($order['customer_name']) ?></p>
          <p><?= e($order['customer_phone']) ?></p>
          <p class="text-charcoal/80 mt-1"><?= e(address_line($order)) ?></p>
          <p class="text-xs text-taupe mt-1"><?= $order['delivery_zone'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka' ?></p>
          <?php if ($order['delivery_instructions']): ?><p class="mt-2 p-2 rounded bg-amber-50 text-amber-900 text-xs">Customer note: <?= e($order['delivery_instructions']) ?></p><?php endif; ?>
        </div>
        <div>
          <p class="text-[11px] uppercase tracking-wider text-taupe font-semibold mb-1">Payment</p>
          <p><?= e($order['payment_method'] === 'COD' ? 'Cash on Delivery' : $order['payment_method']) ?> — <strong><?= e(PAYMENT_STATUSES[$order['payment_status']] ?? '') ?></strong></p>
          <?php if ($order['payment_trx_id']): ?><p class="text-xs">TrxID: <span class="font-mono"><?= e($order['payment_trx_id']) ?></span></p><?php endif; ?>
          <?php if ($order['payment_sender']): ?><p class="text-xs">Paid from: <?= e($order['payment_sender']) ?></p><?php endif; ?>
          <p class="text-xs text-taupe mt-2 no-print">Customer has <?= $customerOrders ?> order<?= $customerOrders === 1 ? '' : 's' ?><?php if ($order['customer_id']): ?> — <a class="underline" href="customer.php?id=<?= (int)$order['customer_id'] ?>">view history</a><?php endif; ?></p>
        </div>
      </div>
      <table class="w-full text-sm mt-4">
        <thead><tr class="text-[11px] uppercase tracking-wider text-taupe text-left border-b border-beige"><th class="py-2">Item</th><th class="py-2 text-right">Price</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Total</th></tr></thead>
        <tbody class="divide-y divide-beige">
          <?php foreach ($items as $it): ?>
          <tr>
            <td class="py-2.5">
              <div class="flex items-center gap-3">
                <img src="<?= e(img_url($it['image'], 'sm')) ?>" alt="" class="w-10 h-10 rounded object-cover border border-taupe/20 no-print">
                <div><span class="font-medium"><?= e($it['product_name']) ?></span><span class="block text-xs text-taupe"><?= e($it['sku']) ?><?= $it['variant_name'] ? ' • ' . e($it['variant_name']) : '' ?></span></div>
              </div>
            </td>
            <td class="py-2.5 text-right"><?= money($it['unit_price']) ?></td>
            <td class="py-2.5 text-right"><?= (int)$it['quantity'] ?></td>
            <td class="py-2.5 text-right font-semibold"><?= money($it['line_total']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="mt-4 ml-auto max-w-xs text-sm space-y-1.5">
        <div class="flex justify-between"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
        <div class="flex justify-between"><span>Delivery</span><span><?= money($order['delivery_fee']) ?></span></div>
        <?php if ((int)$order['discount']): ?><div class="flex justify-between"><span>Discount</span><span>−<?= money($order['discount']) ?></span></div><?php endif; ?>
        <div class="flex justify-between text-base font-bold border-t border-beige pt-2"><span><?= $order['payment_status'] === 'paid' ? 'Total (paid)' : 'Amount to collect' ?></span><span><?= money($order['total']) ?></span></div>
      </div>
    </div>

    <form method="post" class="bg-softwhite p-6 rounded-xl border border-taupe/25 space-y-3 no-print" data-loading-form>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="details">
      <h2 class="font-editorial text-lg">Edit customer &amp; charges</h2>
      <div class="grid sm:grid-cols-2 gap-3">
        <label class="text-xs uppercase tracking-wider font-medium">Name<input name="customer_name" value="<?= e($order['customer_name']) ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="text-xs uppercase tracking-wider font-medium">Phone<input name="customer_phone" value="<?= e($order['customer_phone']) ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="text-xs uppercase tracking-wider font-medium">Delivery area
          <select name="district" class="mt-1 <?= $ic ?>">
            <?php foreach (delivery_area_options() as $a): ?><option <?= $a === $order['district'] ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
            <optgroup label="District (older orders)"><?php foreach (bd_district_list() as $d): ?><option <?= $d === $order['district'] ? 'selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></optgroup>
          </select></label>
        <label class="text-xs uppercase tracking-wider font-medium">Area / thana (optional)<input name="area" value="<?= e($order['area']) ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="text-xs uppercase tracking-wider font-medium sm:col-span-2">Address<textarea name="address" rows="2" class="mt-1 <?= $ic ?>"><?= e($order['address']) ?></textarea></label>
        <label class="text-xs uppercase tracking-wider font-medium sm:col-span-2">Delivery instructions<input name="delivery_instructions" value="<?= e((string)$order['delivery_instructions']) ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="text-xs uppercase tracking-wider font-medium">Delivery charge ৳<input name="delivery_fee" inputmode="numeric" value="<?= (int)$order['delivery_fee'] ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="text-xs uppercase tracking-wider font-medium">Discount ৳<input name="discount" inputmode="numeric" value="<?= (int)$order['discount'] ?>" class="mt-1 <?= $ic ?>"></label>
      </div>
      <p class="text-xs text-taupe">Total = subtotal (<?= money($order['subtotal']) ?>) + delivery − discount. Product prices in an order never change.</p>
      <button class="<?= a_btn() ?>">Save details</button>
    </form>
  </div>

  <!-- Actions -->
  <div class="xl:col-span-4 space-y-6 no-print">
    <form method="post" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3" data-loading-form>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="status">
      <h2 class="font-editorial text-lg">Order status</h2>
      <select name="status" class="<?= $ic ?>">
        <?php foreach (ORDER_STATUSES as $s): ?><option <?= $order['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <input name="note" maxlength="200" placeholder="Optional note (e.g. courier tracking no.)" class="<?= $ic ?>">
      <button class="<?= a_btn() ?> w-full">Update status</button>
      <p class="text-[11px] text-taupe">Cancelled or Returned puts the items back in stock automatically.</p>
    </form>

    <form method="post" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3" data-loading-form>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="payment">
      <h2 class="font-editorial text-lg">Payment</h2>
      <select name="payment_status" class="<?= $ic ?>">
        <?php foreach (PAYMENT_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $order['payment_status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select>
      <input name="payment_trx_id" value="<?= e((string)$order['payment_trx_id']) ?>" placeholder="Transaction ID (bKash/Nagad)" class="<?= $ic ?>">
      <button class="<?= a_btn('secondary') ?> w-full">Save payment</button>
    </form>

    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25">
      <h2 class="font-editorial text-lg mb-3">Internal notes</h2>
      <form method="post" class="space-y-2 mb-4">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="note">
        <textarea name="note" rows="2" maxlength="2000" required placeholder="Only admins see these notes" class="<?= $ic ?>"></textarea>
        <button class="<?= a_btn('secondary') ?>">Add note</button>
      </form>
      <ul class="space-y-2 text-sm">
        <?php foreach ($notes as $n): ?>
          <li class="p-2.5 rounded-lg bg-ivory border border-taupe/20"><p><?= nl2br_e($n['note']) ?></p><p class="text-[11px] text-taupe mt-1"><?= e($n['admin_name'] ?: ($n['username'] ?? 'Admin')) ?> • <?= e(fmt_date($n['created_at'])) ?></p></li>
        <?php endforeach; ?>
        <?php if (!$notes): ?><li class="text-xs text-taupe">No notes yet.</li><?php endif; ?>
      </ul>
    </div>

    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25">
      <h2 class="font-editorial text-lg mb-3">Status history</h2>
      <ol class="space-y-2 text-sm">
        <?php foreach (array_reverse($history) as $h): ?>
          <li class="border-l-2 border-bronze pl-3">
            <p><span class="font-semibold"><?= e($h['to_status']) ?></span><?= $h['from_status'] ? ' <span class="text-taupe text-xs">from ' . e($h['from_status']) . '</span>' : '' ?></p>
            <?php if ($h['note']): ?><p class="text-xs text-charcoal/75"><?= e($h['note']) ?></p><?php endif; ?>
            <p class="text-[11px] text-taupe"><?= e(fmt_date($h['created_at'])) ?><?= $h['admin_name'] || $h['admin_username'] ? ' • ' . e($h['admin_name'] ?: $h['admin_username']) : ' • Website' ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</div>
<?php admin_footer(); ?>
