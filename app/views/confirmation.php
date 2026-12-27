<?php
/** @var array $order */
$S = settings_all();
$items = order_items((int)$order['id']);
$justPlaced = !empty($_SESSION['just_ordered']) && $_SESSION['just_ordered'] === $order['order_number'];
unset($_SESSION['just_ordered']);
$wa = whatsapp_link("Hello {$S['store_name']}, I just placed an order.\nOrder No: {$order['order_number']}\nName: {$order['customer_name']}\nTotal: " . money($order['total']) . " ({$order['payment_method']})");
$payText = [
    'unpaid' => $order['payment_method'] === 'COD' ? 'Cash on Delivery — pay when you receive' : 'Awaiting ' . $order['payment_method'] . ' payment',
    'pending_verification' => 'TrxID submitted — awaiting verification',
    'paid' => 'Paid',
    'refunded' => 'Refunded',
][$order['payment_status']] ?? $order['payment_status'];
view('partials/header', ['meta' => ['title' => 'Order ' . $order['order_number'] . ' | ' . $S['store_name'], 'noindex' => true]]);
?>
<section>
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
    <div class="bg-softwhite p-6 sm:p-10 rounded-2xl border border-taupe/30 shadow-sm">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-beige gap-4">
        <div>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 text-xs font-semibold mb-2 no-print">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            Order Received
          </span>
          <h1 class="font-editorial text-2xl sm:text-3xl text-charcoal">Thank You for Your Order!</h1>
          <p class="text-xs text-charcoal/70 mt-1">We will call <?= e($order['customer_phone']) ?> to confirm before dispatch. Save your order number to track it.</p>
        </div>
        <div class="text-left sm:text-right">
          <span class="text-[11px] uppercase tracking-widest text-taupe block">Order Number</span>
          <span class="font-mono text-lg font-bold text-charcoal"><?= e($order['order_number']) ?></span>
          <span class="block text-xs text-taupe mt-0.5"><?= e(fmt_date($order['created_at'])) ?></span>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-6 border-b border-beige text-xs">
        <div>
          <h3 class="uppercase tracking-wider text-taupe font-semibold mb-2">Delivery To</h3>
          <p class="font-semibold text-sm text-charcoal"><?= e($order['customer_name']) ?></p>
          <p class="text-charcoal/80 mt-0.5"><?= e($order['customer_phone']) ?></p>
          <p class="text-charcoal/80 mt-1 leading-relaxed"><?= e(address_line($order)) ?></p>
          <?php if ($order['delivery_instructions']): ?><p class="text-charcoal/70 mt-1 italic">Note: <?= e($order['delivery_instructions']) ?></p><?php endif; ?>
        </div>
        <div>
          <h3 class="uppercase tracking-wider text-taupe font-semibold mb-2">Payment &amp; Status</h3>
          <p class="text-charcoal/80">Method: <strong class="text-charcoal"><?= e($order['payment_method'] === 'COD' ? 'Cash on Delivery' : $order['payment_method']) ?></strong></p>
          <p class="text-charcoal/80 mt-1">Payment: <span class="px-2 py-0.5 rounded bg-beige text-charcoal font-medium"><?= e($payText) ?></span></p>
          <p class="text-charcoal/80 mt-1">Order Status: <strong class="text-bronzeDark"><?= e($order['status']) ?></strong></p>
          <?php if ($order['payment_method'] !== 'COD' && $order['payment_status'] === 'unpaid'):
              $num = $order['payment_method'] === 'bKash' ? $S['bkash_number'] : $S['nagad_number']; ?>
            <p class="mt-2 p-2 rounded bg-amber-50 border border-amber-200 text-amber-900">Please send <?= money($order['total']) ?> to our <?= e($order['payment_method']) ?> number <strong><?= e($num) ?></strong> and share the Transaction ID with us on WhatsApp.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="py-6 border-b border-beige">
        <h3 class="text-xs uppercase tracking-wider text-taupe font-semibold mb-3">Ordered Items</h3>
        <div class="divide-y divide-beige text-sm">
          <?php foreach ($items as $it): ?>
          <div class="py-2.5 flex justify-between items-center gap-3">
            <div>
              <span class="font-medium text-charcoal"><?= e($it['product_name']) ?></span>
              <span class="text-xs text-taupe block"><?= $it['variant_name'] ? e($it['variant_name']) . ' • ' : '' ?><?= money($it['unit_price']) ?> × <?= (int)$it['quantity'] ?></span>
            </div>
            <span class="font-semibold text-charcoal"><?= money($it['line_total']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="py-4 space-y-2 text-sm max-w-xs ml-auto">
        <div class="flex justify-between text-charcoal/80"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
        <div class="flex justify-between text-charcoal/80"><span>Delivery (<?= $order['delivery_zone'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka' ?>)</span><span><?= money($order['delivery_fee']) ?></span></div>
        <?php if ((int)$order['discount'] > 0): ?><div class="flex justify-between text-charcoal/80"><span>Discount</span><span>−<?= money($order['discount']) ?></span></div><?php endif; ?>
        <div class="flex justify-between text-base font-bold text-charcoal pt-2 border-t border-beige"><span>Total</span><span><?= money($order['total']) ?></span></div>
      </div>

      <div class="mt-8 pt-6 border-t border-beige flex flex-wrap items-center justify-between gap-3 no-print">
        <div class="flex flex-wrap gap-3">
          <?php if ($wa): ?>
          <a href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer" class="px-5 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs uppercase tracking-wider font-medium transition inline-flex items-center gap-2"><span>Send Order on WhatsApp</span><span>→</span></a>
          <?php endif; ?>
          <button type="button" onclick="window.print()" class="px-4 py-3 rounded-xl bg-beige text-charcoal text-xs uppercase tracking-wider font-medium hover:bg-taupe/30 transition">Print / Save Invoice</button>
        </div>
        <a href="<?= e(url()) ?>" class="px-5 py-3 rounded-xl bg-charcoal text-ivory text-xs uppercase tracking-wider font-medium hover:bg-bronze transition">Back to Store</a>
      </div>
    </div>
  </div>
</section>
<?php if ($justPlaced): ?>
<script type="application/json" id="purchase-event"><?= js_json([
    'order_number' => $order['order_number'],
    'value' => (int)$order['total'],
    'shipping' => (int)$order['delivery_fee'],
    'items' => array_map(fn($i) => ['id' => $i['sku'], 'name' => $i['product_name'], 'quantity' => (int)$i['quantity'], 'price' => (int)$i['unit_price']], $items),
]) ?></script>
<?php endif; ?>
<?php view('partials/footer'); ?>
