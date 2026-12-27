<?php
$S = settings_all();
$storeName = $S['store_name'];
$wa = whatsapp_link($S['whatsapp_message'] ?: 'Hello China Style, I would like to know more about your products.');
$tel = preg_replace('/[^0-9+]/', '', (string)$S['contact_phone']);
$waIcon = 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z';
$cats = catalog_categories();
?>
  </main>

  <!-- EDITORIAL FOOTER -->
  <footer class="bg-charcoal text-ivory pt-10 pb-24 sm:pt-16 sm:pb-12 border-t border-white/10 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-2 lg:grid-cols-12 gap-x-6 gap-y-8 sm:gap-10 pb-8 sm:pb-12 border-b border-white/15">
        <div class="col-span-2 lg:col-span-4 space-y-4">
          <img src="<?= e(asset('assets/img/logo-header.png')) ?>" alt="<?= e($storeName) ?>" width="420" height="132" class="h-11 w-auto bg-white rounded-lg px-2.5 py-1.5">
          <p class="text-xs text-beige/75 leading-relaxed max-w-sm">Fashion accessories sourced with care — bags, sunglasses and watches delivered with Cash on Delivery to all 64 districts of Bangladesh.</p>
          <?php if ($S['support_hours']): ?><p class="text-xs text-beige/70"><strong class="text-beige/90">Support hours:</strong> <?= e($S['support_hours']) ?></p><?php endif; ?>
        </div>
        <div class="lg:col-span-2 space-y-3 text-xs">
          <h3 class="uppercase tracking-widest text-brand font-semibold mb-3">Collections</h3>
          <?php if (offer_product_count()): ?><a href="<?= e(url('offers')) ?>" class="block text-brand font-semibold hover:text-white transition"><?= e($S['offer_title'] ?: 'Hot Deals') ?></a><?php endif; ?>
          <?php foreach ($cats as $c): ?>
            <a href="<?= e(url('category/' . $c['slug'])) ?>" class="block text-beige/80 hover:text-white transition"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
          <a href="<?= e(url('new-arrivals')) ?>" class="block text-beige/80 hover:text-white transition">New Arrivals</a>
          <a href="<?= e(url('best-sellers')) ?>" class="block text-beige/80 hover:text-white transition">Best Sellers</a>
          <a href="<?= e(url('shop')) ?>" class="block text-beige/80 hover:text-white transition">All Accessories</a>
        </div>
        <div class="lg:col-span-3 space-y-3 text-xs">
          <h3 class="uppercase tracking-widest text-brand font-semibold mb-3">Customer Care &amp; Policies</h3>
          <a href="<?= e(url('page/shipping')) ?>" class="block text-beige/80 hover:text-white transition">Shipping &amp; Delivery Policy</a>
          <a href="<?= e(url('page/returns')) ?>" class="block text-beige/80 hover:text-white transition">Return &amp; Exchange Policy</a>
          <a href="<?= e(url('page/privacy')) ?>" class="block text-beige/80 hover:text-white transition">Privacy Policy</a>
          <a href="<?= e(url('page/terms')) ?>" class="block text-beige/80 hover:text-white transition">Terms &amp; Conditions</a>
          <a href="<?= e(url('track')) ?>" class="block text-beige/80 hover:text-white transition">Track Your Order</a>
        </div>
        <address class="col-span-2 lg:col-span-3 not-italic text-xs space-y-3">
          <h3 class="uppercase tracking-widest text-brand font-semibold mb-3">Contact Us</h3>
          <?php if ($S['contact_phone']): ?>
          <a href="tel:<?= e($tel) ?>" class="flex items-center gap-2.5 text-beige/85 hover:text-white transition">
            <svg class="w-4 h-4 text-brand flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            <span><?= e($S['contact_phone']) ?> <span class="text-beige/50">(Call / WhatsApp)</span></span>
          </a>
          <?php endif; ?>
          <?php if ($S['store_email']): ?>
          <a href="mailto:<?= e($S['store_email']) ?>" class="flex items-center gap-2.5 text-beige/85 hover:text-white transition break-all">
            <svg class="w-4 h-4 text-brand flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <span><?= e($S['store_email']) ?></span>
          </a>
          <?php endif; ?>
          <?php if ($S['store_address']): ?>
          <p class="flex items-start gap-2.5 text-beige/85">
            <svg class="w-4 h-4 text-brand flex-shrink-0 mt-px" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span><?= e($S['store_address']) ?></span>
          </p>
          <?php endif; ?>
          <div class="flex items-center gap-2.5 pt-2">
            <?php if ($S['facebook_url']): ?><a href="<?= e($S['facebook_url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($storeName) ?> on Facebook" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1877F2] flex items-center justify-center transition"><svg class="w-[18px] h-[18px] fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z' ?>"/></svg></a><?php endif; ?>
            <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Chat with <?= e($storeName) ?> on WhatsApp" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#25D366] flex items-center justify-center transition"><svg class="w-[18px] h-[18px] fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $waIcon ?>"/></svg></a><?php endif; ?>
            <?php if ($S['instagram_url']): ?><a href="<?= e($S['instagram_url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($storeName) ?> on Instagram" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#E4405F] flex items-center justify-center transition"><svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a><?php endif; ?>
            <?php if ($S['tiktok_url']): ?><a href="<?= e($S['tiktok_url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($storeName) ?> on TikTok" class="h-10 px-3.5 rounded-full bg-white/10 hover:bg-white/20 flex items-center transition">TikTok</a><?php endif; ?>
          </div>
        </address>
      </div>
      <div class="pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-taupe gap-4">
        <p>© <?= date('Y') ?> <?= e($storeName) ?>. All Rights Reserved.</p>
        <div class="flex items-center gap-3">
          <?php foreach (enabled_payment_methods() as $code => $label): ?>
            <span class="px-2.5 py-1 rounded bg-white/5 text-beige/80"><?= e($code === 'COD' ? 'Cash on Delivery' : $code) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </footer>

  <!-- SLIDE-OVER SHOPPING BAG -->
  <div id="cart-backdrop" data-cart-close class="fixed inset-0 bg-charcoal/50 z-50 hidden no-print"></div>
  <aside id="cart-drawer" class="fixed top-0 right-0 bottom-0 w-full max-w-md bg-ivory z-50 transform translate-x-full transition-transform duration-300 flex flex-col justify-between border-l border-taupe/30 no-print" aria-label="Shopping bag">
    <div class="px-5 py-4 bg-softwhite border-b border-taupe/20">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <h2 class="font-editorial text-xl text-charcoal">Your Bag</h2>
          <span data-cart-count class="px-2 py-0.5 rounded-full bg-beige text-charcoal text-xs font-semibold">0</span>
        </div>
        <button type="button" data-cart-close class="p-2 -mr-2 text-charcoal hover:text-brandDark rounded-lg" aria-label="Close bag">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <p data-cart-added class="hidden mt-2 text-[13px] font-medium text-emerald-800 flex items-center gap-1.5" role="status">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span>Added to your bag</span>
      </p>
    </div>
    <div id="cart-items-container" class="flex-grow overflow-y-auto px-5 py-2 divide-y divide-taupe/20"></div>
    <div id="cart-drawer-footer" class="p-5 bg-softwhite border-t border-taupe/25 space-y-3.5 hidden">
      <div data-cart-offer class="hidden"></div>
      <div class="space-y-1.5 text-sm">
        <div class="flex justify-between text-charcoal/75"><span>Subtotal</span><span id="cart-subtotal-display" class="price text-charcoal">৳0</span></div>
        <div class="flex justify-between text-charcoal/75 text-xs"><span>Delivery</span><span id="cart-delivery-display">Inside Dhaka <?= money($S['fee_inside']) ?> • Outside <?= money($S['fee_outside']) ?></span></div>
      </div>
      <div class="grid grid-cols-1 gap-2.5">
        <a href="<?= e(url('checkout')) ?>" data-cart-checkout class="w-full py-4 rounded-xl bg-charcoal text-ivory text-[14px] font-semibold hover:bg-brandDark transition shadow-sm text-center">Checkout — Cash on Delivery →</a>
        <a href="<?= e(url('shop')) ?>" data-cart-locked class="hidden w-full py-4 rounded-xl bg-brand text-charcoal text-[14px] font-semibold hover:bg-brandDark hover:text-white transition text-center"></a>
        <button type="button" data-cart-close class="w-full py-2 text-charcoal/75 text-[13px] font-medium underline underline-offset-4 hover:text-charcoal transition">Continue shopping</button>
      </div>
    </div>
  </aside>

  <?php if ($wa): ?>
  <a href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp" title="Chat with us on WhatsApp"
     class="wa-float fixed right-4 sm:right-6 bottom-4 sm:bottom-6 z-30 w-14 h-14 sm:w-[60px] sm:h-[60px] rounded-full bg-[#25D366] hover:bg-[#1EBE5A] text-white flex items-center justify-center shadow-[0_6px_20px_rgba(37,211,102,0.45)] transition hover:scale-105 no-print">
    <svg class="w-8 h-8 sm:w-[34px] sm:h-[34px] fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $waIcon ?>"/></svg>
  </a>
  <?php endif; ?>

  <div id="toast-notification" role="status" aria-live="polite" class="fixed top-20 right-4 z-[60] max-w-sm bg-charcoal text-ivory px-4 py-3 rounded-xl shadow-xl border border-taupe/30 transform translate-x-[calc(100%+2rem)] transition-transform duration-300 flex items-center gap-3 text-xs no-print">
    <span class="w-2 h-2 rounded-full bg-bronze flex-shrink-0"></span>
    <span id="toast-message"></span>
  </div>

  <script src="<?= e(asset('assets/js/store.js')) ?>" defer></script>
</body>
</html>
