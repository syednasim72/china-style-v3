<?php
$S = settings_all();
$methods = enabled_payment_methods();
view('partials/header', ['meta' => ['title' => 'Checkout | ' . $S['store_name'], 'noindex' => true, 'body_class' => 'is-checkout']]);
$field = 'w-full px-3.5 py-3 rounded-lg bg-ivory border border-taupe/35 text-sm text-charcoal focus:outline-none focus:border-charcoal';
$label = 'block text-xs uppercase tracking-wider text-charcoal font-medium mb-1.5';
?>
<section data-checkout-page>
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-12">
    <div class="mb-4 sm:mb-8">
      <a href="<?= e(url('shop')) ?>" class="text-xs uppercase tracking-widest text-taupe hover:text-charcoal mb-2 inline-flex items-center gap-1"><span>← Continue Shopping</span></a>
      <h1 class="font-editorial text-2xl sm:text-4xl text-charcoal">Checkout</h1>
      <p class="text-xs sm:text-sm text-charcoal/75 mt-1">No account needed — just your name, phone and address. Pay cash when your parcel arrives.</p>
    </div>

    <noscript><div class="p-4 mb-6 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900">Please enable JavaScript to place an order, or order on WhatsApp.</div></noscript>

    <div data-checkout-empty class="hidden text-center py-16 bg-softwhite rounded-2xl border border-taupe/25">
      <p class="font-editorial text-2xl mb-2">Your Shopping Bag is Empty</p>
      <p class="text-sm text-charcoal/70 mb-6">Add a few pieces before checking out.</p>
      <a href="<?= e(url('shop')) ?>" class="inline-block px-6 py-3 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest">Explore Collection</a>
    </div>

    <form id="checkout-form" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-8">
      <a href="#order-summary" class="lg:hidden flex items-center justify-between p-3.5 rounded-xl bg-charcoal text-ivory text-sm">
        <span class="flex items-center gap-2"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>Order summary · <span data-sum-count>0 items</span></span>
        <span class="font-bold" data-sum-total>৳0</span>
      </a>
      <div class="lg:col-span-7 space-y-4 sm:space-y-6">
        <div data-form-error class="hidden p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900"></div>

        <div class="bg-softwhite p-4 sm:p-8 rounded-xl sm:rounded-2xl border border-taupe/25 space-y-4">
          <div class="flex items-center justify-between border-b border-beige pb-3">
            <h2 class="font-editorial text-lg sm:text-xl text-charcoal">1. Customer Information</h2>
            <span class="text-[11px] uppercase tracking-wider text-bronze font-semibold">Guest Order</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="chk-phone" class="<?= $label ?>">Mobile Number *</label>
              <input type="tel" id="chk-phone" name="phone" required inputmode="numeric" maxlength="14" autocomplete="tel" placeholder="017XXXXXXXX" class="<?= $field ?>" />
              <p class="text-[11px] text-taupe mt-1">11 digits — we call to confirm your order</p>
              <p data-error-for="phone" class="text-[11px] text-rose-700 mt-1 hidden"></p>
            </div>
            <div>
              <label for="chk-name" class="<?= $label ?>">Full Name *</label>
              <input type="text" id="chk-name" name="name" required maxlength="120" autocomplete="name" placeholder="e.g. Sadiya Rahman" class="<?= $field ?>" />
              <p data-error-for="name" class="text-[11px] text-rose-700 mt-1 hidden"></p>
            </div>
          </div>
        </div>

        <div class="bg-softwhite p-4 sm:p-8 rounded-xl sm:rounded-2xl border border-taupe/25 space-y-4">
          <h2 class="font-editorial text-lg sm:text-xl text-charcoal border-b border-beige pb-3">2. Delivery Address</h2>
          <fieldset>
            <legend class="<?= $label ?>">Delivery Area *</legend>
            <div class="grid grid-cols-2 gap-3">
              <label class="flex flex-col p-3.5 rounded-xl border border-taupe/40 has-[:checked]:border-charcoal has-[:checked]:bg-ivory has-[:checked]:ring-1 has-[:checked]:ring-charcoal cursor-pointer transition">
                <span class="flex items-center gap-2 text-sm font-semibold text-charcoal"><input type="radio" name="zone" value="inside" class="accent-charcoal w-4 h-4"> Inside Dhaka</span>
                <span data-fee-inside class="text-xs text-charcoal/70 mt-0.5 pl-6">Delivery <?= money($S['fee_inside']) ?></span>
              </label>
              <label class="flex flex-col p-3.5 rounded-xl border border-taupe/40 has-[:checked]:border-charcoal has-[:checked]:bg-ivory has-[:checked]:ring-1 has-[:checked]:ring-charcoal cursor-pointer transition">
                <span class="flex items-center gap-2 text-sm font-semibold text-charcoal"><input type="radio" name="zone" value="outside" class="accent-charcoal w-4 h-4"> Outside Dhaka</span>
                <span data-fee-outside class="text-xs text-charcoal/70 mt-0.5 pl-6">Delivery <?= money($S['fee_outside']) ?></span>
              </label>
            </div>
            <p data-error-for="zone" class="text-[11px] text-rose-700 mt-1 hidden"></p>
          </fieldset>
          <div>
            <label for="chk-address" class="<?= $label ?>">Full Address *</label>
            <textarea id="chk-address" name="address" rows="2" required maxlength="500" autocomplete="street-address" placeholder="House, road, area / thana, district, landmark" class="<?= $field ?>"></textarea>
            <p data-error-for="address" class="text-[11px] text-rose-700 mt-1 hidden"></p>
          </div>
          <details class="group">
            <summary class="list-none cursor-pointer inline-flex items-center gap-1.5 text-xs font-medium text-charcoal/75 hover:text-charcoal select-none [&::-webkit-details-marker]:hidden">
              <span class="w-5 h-5 rounded-full border border-taupe/50 flex items-center justify-center text-[13px] leading-none group-open:rotate-45 transition">+</span> Add a delivery note (optional)
            </summary>
            <label for="chk-note" class="sr-only">Delivery note</label>
            <input type="text" id="chk-note" name="instructions" maxlength="500" placeholder="Preferred delivery time, landmark or gift message" class="<?= $field ?> mt-2" />
          </details>
        </div>

        <div class="bg-softwhite p-4 sm:p-8 rounded-xl sm:rounded-2xl border border-taupe/25 space-y-4">
          <h2 class="font-editorial text-lg sm:text-xl text-charcoal border-b border-beige pb-3">3. Payment Method</h2>
          <div class="space-y-3">
            <?php $first = true; foreach ($methods as $code => $name): ?>
            <label class="flex items-start gap-3 p-4 rounded-xl border border-taupe/30 has-[:checked]:border-charcoal has-[:checked]:bg-ivory/70 cursor-pointer transition">
              <input type="radio" name="payment_method" value="<?= e($code) ?>" <?= $first ? 'checked' : '' ?> class="mt-1 accent-charcoal" />
              <div class="text-xs">
                <span class="font-semibold text-charcoal text-sm block"><?= e($name) ?></span>
                <span class="text-charcoal/75"><?= $code === 'COD' ? 'Pay in cash to the delivery rider when you receive your parcel.' : 'Send money to our ' . e($code) . ' number and enter the Transaction ID. We verify it before dispatch.' ?></span>
              </div>
            </label>
            <?php $first = false; endforeach; ?>
          </div>
          <?php if (count($methods) > 1): ?>
          <div data-manual-pay class="hidden p-4 rounded-xl bg-beige border border-taupe/40 text-xs space-y-3">
            <p class="font-medium text-charcoal">Send the total amount to our <span data-pay-name></span> number <strong data-pay-number></strong> (Send Money), then enter the details below.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] uppercase font-medium text-charcoal mb-1" for="chk-sender">Your number (sent from)</label>
                <input type="tel" id="chk-sender" name="payment_sender" maxlength="14" placeholder="01XXXXXXXXX" class="w-full px-3 py-2 rounded bg-softwhite border border-taupe/40 text-xs" />
                <p data-error-for="payment_sender" class="text-[11px] text-rose-700 mt-1 hidden"></p>
              </div>
              <div>
                <label class="block text-[11px] uppercase font-medium text-charcoal mb-1" for="chk-trx">Transaction ID (TrxID)</label>
                <input type="text" id="chk-trx" name="payment_trx_id" maxlength="30" placeholder="e.g. 9BK7X2LQ4M" class="w-full px-3 py-2 rounded bg-softwhite border border-taupe/40 text-xs uppercase" />
                <p data-error-for="payment_trx_id" class="text-[11px] text-rose-700 mt-1 hidden"></p>
              </div>
            </div>
            <p class="text-[11px] text-charcoal/70 italic">You can also place the order now and pay later — we will call to confirm.</p>
          </div>
          <script type="application/json" id="pay-numbers"><?= js_json(['bKash' => $S['bkash_number'], 'Nagad' => $S['nagad_number']]) ?></script>
          <?php endif; ?>
        </div>
      </div>

      <div class="lg:col-span-5">
        <div id="order-summary" class="bg-softwhite p-4 sm:p-8 rounded-xl sm:rounded-2xl border border-taupe/25 lg:sticky lg:top-24 scroll-mt-20">
          <h2 class="font-editorial text-lg sm:text-xl text-charcoal border-b border-beige pb-3 mb-4">Order Summary</h2>
          <div data-checkout-items class="divide-y divide-beige max-h-72 overflow-y-auto mb-4">
            <p class="text-xs text-taupe py-4">Loading your bag…</p>
          </div>
          <div class="space-y-2.5 text-sm border-t border-beige pt-4">
            <div class="flex justify-between text-charcoal/80"><span>Subtotal</span><span data-sum-subtotal class="font-medium text-charcoal">৳0</span></div>
            <div class="flex justify-between text-charcoal/80"><span>Delivery Charge</span><span data-sum-delivery class="font-medium text-charcoal">Choose area</span></div>
            <div class="flex justify-between text-base font-bold text-charcoal pt-3 border-t border-taupe/25"><span>Total Payable</span><span data-sum-total class="text-xl">৳0</span></div>
          </div>
          <div data-offer-block class="hidden mt-4 p-3.5 rounded-xl bg-cream border border-brand/40 text-[13px] text-charcoal"></div>
          <button type="submit" data-place-order class="w-full mt-6 py-4 px-6 rounded-xl bg-charcoal text-ivory text-[13px] tracking-wider font-semibold hover:bg-brandDark transition shadow-sm flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-wait">
            <span data-btn-label>CONFIRM ORDER</span><span>→</span>
          </button>
          <ul class="mt-4 grid grid-cols-3 gap-2 text-center text-[11px] text-charcoal/75">
            <li class="p-2 rounded-lg bg-ivory"><span class="block font-semibold text-charcoal">Cash on</span>Delivery</li>
            <li class="p-2 rounded-lg bg-ivory"><span class="block font-semibold text-charcoal">Check</span>before you pay</li>
            <li class="p-2 rounded-lg bg-ivory"><span class="block font-semibold text-charcoal">Easy</span>exchange</li>
          </ul>
          <p class="text-[11px] text-center text-taupe mt-3">By placing an order, you agree to our <a href="<?= e(url('page/terms')) ?>" class="underline">Terms</a> and <a href="<?= e(url('page/returns')) ?>" class="underline">Exchange Policy</a>.</p>
        </div>
      </div>
    </form>
  </div>
</section>
<?php view('partials/footer'); ?>
