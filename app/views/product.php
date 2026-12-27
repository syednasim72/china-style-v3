<?php
/** @var array $product  @var bool $isPreview */
$S = settings_all();
$p = $product;
$price = product_price($p);
$discount = product_discount_pct($p);
$variants = product_variants((int)$p['id']);
$gallery = product_gallery($p);            // every photo, each optionally linked to a colour/option
$images = array_column($gallery, 'path');
$related = products_recommended($p, 8);
$completeLook = products_complete_look($p, array_map(fn($r) => (int)$r['id'], $related), 4);
$avail = product_available_qty($p);
$imgPair = fn(array $list) => array_map(fn($i) => ['src' => img_url($i['path']), 'sm' => img_url($i['path'], 'sm')], $list);

$variantData = array_map(function ($v) use ($p, $price, $gallery, $imgPair) {
    $own = array_values(array_filter($gallery, fn($i) => $i['variant_id'] === (int)$v['id']));
    return [
        'id' => (int)$v['id'],
        'name' => $v['name'],
        'sku' => ($v['sku'] ?? '') ?: $p['sku'],
        'price' => max(0, $price + (int)$v['price_adjust']),
        'regular' => max(0, (int)$p['regular_price'] + (int)$v['price_adjust']),
        'available' => variant_available_qty($p, $v),
        'swatch' => $own ? img_url($own[0]['path'], 'sm') : null,
        'images' => $imgPair(gallery_for_variant($gallery, (int)$v['id'])),
    ];
}, $variants);
$hasSwatches = (bool)array_filter(array_column($variantData, 'swatch'));
$firstAvailable = null;
foreach ($variantData as $vd) {
    if ($vd['available'] > 0) {
        $firstAvailable = $vd;
        break;
    }
}
$selected = $firstAvailable ?? ($variantData[0] ?? null);
$shownPrice = $selected['price'] ?? $price;
$shownRegular = $selected['regular'] ?? (int)$p['regular_price'];
$shownImages = $selected ? $selected['images'] : $imgPair(gallery_for_variant($gallery, null));
$freeMin = (int)$S['free_delivery_min'];
$isOffer = (int)($p['is_offer'] ?? 0) === 1;
$offerRule = offer_rule();
$offerMin = $isOffer && $offerRule['active'] ? $offerRule['min'] : 0;
$gate = $offerMin > 0 ? ' data-offer-gated' : '';
$gateHide = $offerMin > 0 && $shownPrice < $offerMin ? ' hidden' : '';
$shownAvail = $variants ? array_sum(array_column($variantData, 'available')) > 0 : $avail > 0;

$metaDesc = $p['meta_description'] ?: str_limit(trim(preg_replace('/\s+/', ' ', (string)$p['description'])), 160);
$imgAbs = $images ? (preg_match('#^https?://#', $images[0]) ? $images[0] : abs_url($images[0])) : null;
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $p['name'],
    'sku' => $p['sku'],
    'description' => $metaDesc,
    'category' => $p['category_name'],
    'brand' => ['@type' => 'Brand', 'name' => $S['store_name']],
    'image' => array_map(fn($i) => preg_match('#^https?://#', $i) ? $i : abs_url($i), $images),
    'offers' => [
        '@type' => 'Offer',
        'url' => abs_url('product/' . $p['slug']),
        'priceCurrency' => 'BDT',
        'price' => (string)$price,
        'availability' => $shownAvail ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'itemCondition' => 'https://schema.org/NewCondition',
    ],
];
$crumbs = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => abs_url()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $p['category_name'], 'item' => abs_url('category/' . $p['category_slug'])],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $p['name'], 'item' => abs_url('product/' . $p['slug'])],
    ],
];
view('partials/header', ['meta' => [
    'title' => ($p['meta_title'] ?: $p['name'] . ' — ' . $p['category_name']) . ' | ' . $S['store_name'],
    'description' => $metaDesc,
    'canonical' => abs_url('product/' . $p['slug']),
    'image' => $imgAbs,
    'og_type' => 'product',
    'schema' => $isPreview ? [] : [$schema, $crumbs],
    'nav' => 'cat:' . $p['category_slug'],
    'noindex' => $isPreview,
    'body_class' => 'has-buybar',
]]);
?>
<?php if ($isPreview): ?>
  <div class="bg-amber-100 border-b border-amber-300 text-amber-900 text-xs text-center py-2 font-semibold uppercase tracking-wider">Preview — this product is not published. Only signed-in admins can see this page.</div>
<?php endif; ?>
<section data-product-page data-product='<?= e(js_json([
    'id' => (int)$p['id'], 'name' => $p['name'], 'sku' => $p['sku'], 'price' => $price, 'regular' => (int)$p['regular_price'],
    'available' => $avail, 'variants' => $variantData, 'category' => $p['category_name'], 'selected' => $selected['id'] ?? null, 'is_offer' => $isOffer, 'offer_min' => $offerMin,
])) ?>'>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-12">
    <nav class="hidden sm:flex items-center space-x-2 text-xs text-taupe uppercase tracking-wider mb-6" aria-label="Breadcrumb">
      <a href="<?= e(url()) ?>" class="hover:text-charcoal">Home</a><span>/</span>
      <a href="<?= e(url('category/' . $p['category_slug'])) ?>" class="hover:text-charcoal"><?= e($p['category_name']) ?></a><span>/</span>
      <span class="text-charcoal font-medium truncate max-w-[200px] sm:max-w-xs"><?= e($p['name']) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-8 lg:gap-12">
      <div class="lg:col-span-6 space-y-2.5 sm:space-y-4">
        <div data-swipe class="aspect-square rounded-xl sm:rounded-2xl overflow-hidden bg-softwhite border border-taupe/20 relative touch-pan-y">
          <img id="pdp-main-image" src="<?= e($shownImages[0]['src'] ?? img_url(null)) ?>" alt="<?= e($p['name']) ?><?= $selected ? ' — ' . e($selected['name']) : '' ?>" fetchpriority="high"
               onerror="this.onerror=null;this.src='<?= e(url('assets/img/placeholder.svg')) ?>'" class="w-full h-full object-cover object-center transition-opacity duration-200" />
          <?php if ($discount > 0): ?>
            <span data-discount-badge class="absolute top-3 left-3 sm:top-4 sm:left-4 px-2.5 py-1 rounded-full bg-brand text-white text-[11px] sm:text-xs font-semibold tracking-wide">-<?= $discount ?>% OFF</span>
          <?php endif; ?>
          <span data-img-count class="sm:hidden absolute bottom-3 right-3 px-2 py-0.5 rounded-full bg-charcoal/60 text-white text-[11px] font-medium <?= count($shownImages) > 1 ? '' : 'hidden' ?>">1/<?= count($shownImages) ?></span>
        </div>
        <div data-thumbs class="grid grid-cols-5 gap-2 sm:gap-3 <?= count($shownImages) > 1 ? '' : 'hidden' ?>">
          <?php foreach ($shownImages as $i => $img): ?>
            <button type="button" data-thumb="<?= e($img['src']) ?>" class="aspect-square rounded-lg overflow-hidden border-2 <?= $i === 0 ? 'border-charcoal' : 'border-transparent' ?> hover:border-charcoal/60 bg-softwhite" aria-label="View image <?= $i + 1 ?>">
              <img src="<?= e($img['sm']) ?>" alt="" loading="lazy" class="w-full h-full object-cover" />
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="lg:col-span-6 flex flex-col">
        <div class="flex items-center justify-between text-[10px] sm:text-xs text-taupe uppercase tracking-widest mb-1.5 sm:mb-2">
          <span><?= e($p['category_name']) ?></span>
          <span>SKU: <strong data-sku class="text-charcoal"><?= e($selected['sku'] ?? $p['sku']) ?></strong></span>
        </div>
        <h1 class="font-editorial text-2xl sm:text-4xl text-charcoal leading-tight mb-2.5 sm:mb-4"><?= e($p['name']) ?></h1>

        <div class="mb-4 pb-4 sm:mb-5 sm:pb-5 border-b border-taupe/20">
          <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <span data-price class="price text-[26px] sm:text-[32px] text-charcoal leading-none"><?= money($shownPrice) ?></span>
            <?php if ($discount > 0): ?>
              <span data-regular class="text-base sm:text-lg text-taupe line-through"><?= money($shownRegular) ?></span>
              <span data-save class="px-2 py-0.5 rounded-md bg-brand/15 text-brandDark text-xs font-semibold">Save <?= money($shownRegular - $shownPrice) ?></span>
            <?php endif; ?>
          </div>
          <?php if ($offerMin > 0): ?>
            <p class="mt-3 p-2.5 rounded-lg bg-cream border border-brand/40 text-[12px] sm:text-[13px] text-[#7a4b08] flex items-start gap-1.5">
              <svg class="w-4 h-4 mt-px flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg>
              <span><?= e(offer_text('offer_notice', ['min' => $offerMin])) ?></span>
            </p>
          <?php endif; ?>
          <p class="mt-2 text-xs text-charcoal/70">Cash on Delivery available • Delivery <?= money($S['fee_inside']) ?> inside Dhaka, <?= money($S['fee_outside']) ?> outside<?= $freeMin > 0 ? ' • <strong class="text-charcoal">Free delivery over ' . money($freeMin) . '</strong>' : '' ?></p>
        </div>


        <?php if ($variants): ?>
        <div class="mb-5 sm:mb-6">
          <p class="block text-[13px] text-charcoal font-semibold mb-2.5">
            <?= e($p['variant_label']) ?>: <span data-variant-label class="font-normal text-charcoal/75"><?= e($selected['name'] ?? '') ?></span>
          </p>
          <div class="flex flex-wrap gap-2.5 sm:gap-3" role="radiogroup" aria-label="<?= e($p['variant_label']) ?>">
            <?php foreach ($variantData as $vd): $isSel = $selected && $vd['id'] === $selected['id']; $out = $vd['available'] <= 0; ?>
              <?php if ($hasSwatches): ?>
              <button type="button" data-variant="<?= $vd['id'] ?>" data-style="swatch" role="radio" aria-checked="<?= $isSel ? 'true' : 'false' ?>" aria-label="<?= e($vd['name']) ?><?= $out ? ' (sold out)' : '' ?>" title="<?= e($vd['name']) ?>"
                class="group w-[64px] sm:w-[72px] text-center <?= $out ? 'opacity-45' : '' ?>">
                <span data-ring class="block relative w-[56px] h-[56px] sm:w-[64px] sm:h-[64px] mx-auto rounded-full p-[3px] border-2 transition <?= $isSel ? 'border-charcoal' : 'border-taupe/25 group-hover:border-charcoal/50' ?>">
                  <?php if ($vd['swatch']): ?>
                    <img src="<?= e($vd['swatch']) ?>" alt="" loading="lazy" class="w-full h-full rounded-full object-cover bg-beige">
                  <?php else: ?>
                    <span class="w-full h-full rounded-full bg-beige flex items-center justify-center text-[11px] font-semibold text-charcoal"><?= e(mb_substr($vd['name'], 0, 3)) ?></span>
                  <?php endif; ?>
                  <?php if ($out): ?><span class="absolute inset-0 m-auto w-[120%] h-[2px] bg-charcoal/50 -rotate-45 -translate-x-[8%]"></span><?php endif; ?>
                </span>
                <span class="block mt-1 text-[11px] leading-tight text-charcoal/80 truncate"><?= e($vd['name']) ?></span>
              </button>
              <?php else: ?>
              <button type="button" data-variant="<?= $vd['id'] ?>" data-style="pill" role="radio" aria-checked="<?= $isSel ? 'true' : 'false' ?>"
                class="min-w-[56px] px-4 py-2.5 rounded-lg text-[13px] font-medium border transition <?= $isSel ? 'bg-charcoal text-ivory border-charcoal' : 'bg-softwhite text-charcoal border-taupe/40 hover:border-charcoal' ?> <?= $out ? 'opacity-50 line-through' : '' ?>">
                <?= e($vd['name']) ?>
              </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="flex flex-wrap items-center justify-between gap-4 mb-5 sm:mb-6 p-3.5 sm:p-4 rounded-xl bg-beige/60 border border-taupe/20">
          <div>
            <span class="text-xs uppercase tracking-wider text-charcoal/70 block">Availability</span>
            <span data-stock class="text-sm font-semibold flex items-center gap-1.5 mt-0.5"></span>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-xs uppercase tracking-wider text-charcoal/70">Qty</span>
            <div class="inline-flex items-center rounded-lg bg-softwhite border border-taupe/35">
              <button type="button" data-qty="-1" class="w-9 h-9 flex items-center justify-center text-charcoal hover:bg-beige rounded-l-lg transition" aria-label="Decrease quantity">−</button>
              <input data-qty-input type="number" value="1" min="1" max="20" readonly aria-label="Quantity" class="w-10 text-center text-sm font-semibold text-charcoal bg-transparent focus:outline-none" />
              <button type="button" data-qty="1" class="w-9 h-9 flex items-center justify-center text-charcoal hover:bg-beige rounded-r-lg transition" aria-label="Increase quantity">+</button>
            </div>
          </div>
        </div>

        <div class="hidden sm:flex gap-3.5 mb-4">
          <button type="button" data-add-to-cart class="flex-1 py-4 px-6 rounded-xl bg-softwhite text-charcoal border-2 border-charcoal text-[13px] font-semibold hover:bg-beige transition flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            <span>Add to Cart</span>
          </button>
          <button type="button" data-buy-now<?= $gate ?> class="flex-1<?= $gateHide ?> py-4 px-6 rounded-xl bg-charcoal text-ivory text-[13px] font-semibold hover:bg-brandDark transition flex items-center justify-center gap-2 shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
            <span>Order Now — Cash on Delivery</span><span aria-hidden="true">→</span>
          </button>
        </div>
        <?php view('partials/trust_row'); ?>
        <?php if ($p['description']): ?>
          <div class="text-sm sm:text-base text-charcoal/80 leading-relaxed mb-5 sm:mb-6 pt-1"><?= nl2br_e($p['description']) ?></div>
        <?php endif; ?>


        <div class="space-y-3 sm:border-t border-taupe/25 sm:pt-6 text-xs text-charcoal/80">
          <div class="p-3.5 rounded-lg bg-softwhite border border-taupe/20 flex items-start gap-3">
            <svg class="w-5 h-5 text-bronze flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            <div>
              <p class="font-semibold text-charcoal">Delivery Charges</p>
              <p class="mt-0.5">Inside Dhaka: <strong><?= money($S['fee_inside']) ?></strong> (24–48 hrs) • Outside Dhaka: <strong><?= money($S['fee_outside']) ?></strong> (2–4 days)<?= (int)$S['free_delivery_min'] > 0 ? ' • Free delivery on orders over ' . money($S['free_delivery_min']) : '' ?></p>
            </div>
          </div>
          <div class="p-3.5 rounded-lg bg-softwhite border border-taupe/20 flex items-start gap-3">
            <svg class="w-5 h-5 text-bronze flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <div>
              <p class="font-semibold text-charcoal">Easy Inspection &amp; Exchange</p>
              <p class="mt-0.5">Check your accessory in front of the delivery rider. <a href="<?= e(url('page/returns')) ?>" class="underline">Read our exchange policy</a>.</p>
            </div>
          </div>
          <?php if ($p['details']): ?>
          <div class="p-3.5 rounded-lg bg-softwhite border border-taupe/20">
            <p class="font-semibold text-charcoal mb-1">Product Details &amp; Care</p>
            <div class="text-charcoal/75 leading-relaxed"><?= nl2br_e($p['details']) ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php view('partials/product_rail', ['title' => 'You May Also Like', 'items' => $related, 'class' => 'mt-10 sm:mt-20 pt-8 sm:pt-12 border-t border-taupe/25']); ?>
    <?php view('partials/product_rail', ['title' => 'Complete Your Look', 'subtitle' => 'Pairs well with this piece', 'items' => $completeLook, 'class' => 'mt-8 sm:mt-14']); ?>
  </div>

  <div class="sm:hidden fixed bottom-0 left-0 right-0 bg-softwhite/95 backdrop-blur-md border-t border-taupe/30 px-3 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] z-30 flex items-center gap-2.5 no-print shadow-[0_-4px_16px_rgba(0,0,0,0.06)]">
    <?php $waProduct = whatsapp_link('Hello China Style, I want to know about: ' . $p['name'] . ' (' . $p['sku'] . ') ' . product_url($p)); ?>
    <?php if ($waProduct): ?>
    <a href="<?= e($waProduct) ?>" target="_blank" rel="noopener" aria-label="Ask about this product on WhatsApp" class="flex-shrink-0 w-12 h-12 rounded-lg bg-[#25D366] text-white flex items-center justify-center">
      <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z' ?>"/></svg>
    </a>
    <?php endif; ?>
    <div class="pr-0.5 min-w-0">
      <span class="block text-[10px] uppercase text-taupe">Price</span>
      <span data-price class="price text-[16px] text-charcoal whitespace-nowrap"><?= money($shownPrice) ?></span>
    </div>
    <button type="button" data-add-to-cart class="flex-1 py-3.5 rounded-lg <?= $gateHide ? 'bg-charcoal text-white' : 'border border-charcoal text-charcoal' ?> text-[13px] font-semibold disabled:opacity-40">Add to Cart</button>
    <button type="button" data-buy-now<?= $gate ?> class="flex-[1.25]<?= $gateHide ?> py-3.5 rounded-lg bg-charcoal text-ivory text-[13px] font-semibold disabled:opacity-40">Order Now</button>
  </div>
  <div class="h-20 sm:hidden"></div>
</section>
<?php view('partials/footer'); ?>
