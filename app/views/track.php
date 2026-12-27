<?php
$S = settings_all();
$order = null;
$error = '';
$number = strtoupper(mb_substr(trim((string)($_POST['order_number'] ?? '')), 0, 30));
$phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 20);
if (is_post()) {
    csrf_require();
    if (!rate_limit('track:' . client_ip(), 20, 600)) {
        $error = 'Too many lookups. Please wait a few minutes and try again.';
    } elseif ($number === '' || $phone === '') {
        $error = 'Please enter both your order number and phone number.';
    } else {
        $order = order_for_tracking($number, $phone);
        if (!$order) {
            $error = 'We could not find an order with that order number and phone number. Please check both and try again.';
        }
    }
}
$steps = ['Pending', 'Confirmed', 'Processing', 'Packed', 'Shipped', 'Delivered'];
view('partials/header', ['meta' => ['title' => 'Track Your Order | ' . $S['store_name'], 'description' => 'Check the delivery status of your ' . $S['store_name'] . ' order.']]);
?>
<section class="max-w-2xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
  <h1 class="font-editorial text-3xl sm:text-4xl text-charcoal mb-2">Track Your Order</h1>
  <p class="text-sm text-charcoal/75 mb-8">Enter the order number from your confirmation and the phone number you used at checkout.</p>

  <form method="post" class="bg-softwhite p-6 rounded-2xl border border-taupe/25 space-y-4">
    <?= csrf_field() ?>
    <div class="grid sm:grid-cols-2 gap-4">
      <label class="block text-xs uppercase tracking-wider font-medium">Order Number
        <input name="order_number" required maxlength="30" value="<?= e($number) ?>" placeholder="e.g. CS26-00012" class="mt-1.5 w-full px-3.5 py-3 rounded-lg bg-ivory border border-taupe/35 text-sm normal-case tracking-normal focus:outline-none focus:border-charcoal">
      </label>
      <label class="block text-xs uppercase tracking-wider font-medium">Phone Number
        <input name="phone" type="tel" required maxlength="20" value="<?= e($phone) ?>" placeholder="017XXXXXXXX" class="mt-1.5 w-full px-3.5 py-3 rounded-lg bg-ivory border border-taupe/35 text-sm normal-case tracking-normal focus:outline-none focus:border-charcoal">
      </label>
    </div>
    <button class="w-full sm:w-auto px-8 py-3.5 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest font-semibold hover:bg-bronze transition">Check Status</button>
  </form>

  <?php if ($error): ?>
    <div class="mt-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($order):
      $hist = order_history((int)$order['id']);
      $items = order_items((int)$order['id']);
      $idx = array_search($order['status'], $steps, true);
  ?>
    <div class="mt-8 bg-softwhite p-6 rounded-2xl border border-taupe/25 space-y-5">
      <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
          <p class="text-[11px] uppercase tracking-widest text-taupe">Order</p>
          <p class="font-mono font-bold text-lg"><?= e($order['order_number']) ?></p>
          <p class="text-xs text-taupe"><?= e(fmt_date($order['created_at'])) ?></p>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-semibold <?= status_badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
      </div>
      <?php if ($idx !== false): ?>
      <ol class="grid grid-cols-6 gap-1 text-[10px] uppercase tracking-wider text-center">
        <?php foreach ($steps as $i => $s): ?>
          <li><div class="h-1.5 rounded-full mb-1.5 <?= $i <= $idx ? 'bg-charcoal' : 'bg-beige' ?>"></div><span class="<?= $i <= $idx ? 'text-charcoal font-semibold' : 'text-taupe' ?>"><?= e($s) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
      <div class="text-sm space-y-1">
        <p>Recipient: <strong><?= e($order['customer_name']) ?></strong> (<?= e($order['district']) ?>)</p>
        <p>Total: <strong><?= money($order['total']) ?></strong> — <?= e($order['payment_method'] === 'COD' ? 'Cash on Delivery' : $order['payment_method']) ?></p>
      </div>
      <div class="text-xs">
        <p class="uppercase tracking-wider text-taupe font-semibold mb-1">Items</p>
        <ul class="space-y-1"><?php foreach ($items as $it): ?><li>• <?= e($it['product_name']) ?><?= $it['variant_name'] ? ' (' . e($it['variant_name']) . ')' : '' ?> × <?= (int)$it['quantity'] ?></li><?php endforeach; ?></ul>
      </div>
      <div class="text-xs border-t border-beige pt-4">
        <p class="uppercase tracking-wider text-taupe font-semibold mb-2">Updates</p>
        <ul class="space-y-1.5">
          <?php foreach (array_reverse($hist) as $h): ?>
            <li class="flex justify-between gap-3"><span><?= e($h['to_status']) ?></span><span class="text-taupe"><?= e(fmt_date($h['created_at'])) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php view('partials/footer'); ?>
