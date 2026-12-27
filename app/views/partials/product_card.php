<?php
/** @var array $p product row with category_name, variant_count */
$discount = product_discount_pct($p);
$price = product_price($p);
$avail = product_available_qty($p);
$outOfStock = $avail <= 0;
$href = product_url($p);
$srcset = img_srcset($p['main_image']);
$isOffer = (int)($p['is_offer'] ?? 0) === 1;
$btn = 'py-2.5 px-2 rounded-lg text-[11px] sm:text-[12px] font-semibold whitespace-nowrap text-center transition';
?>
<article class="group bg-softwhite rounded-xl overflow-hidden border border-taupe/20 flex flex-col justify-between transition hover:shadow-md">
  <div>
    <a href="<?= e($href) ?>" class="block aspect-square bg-beige relative editorial-img-wrap">
      <img src="<?= e(img_url($p['main_image'], 'sm')) ?>" <?= $srcset ? 'srcset="' . e($srcset) . '" sizes="(min-width:1024px) 25vw, 50vw"' : '' ?>
           alt="<?= e($p['name']) ?>" loading="lazy" decoding="async" width="480" height="480"
           onerror="this.onerror=null;this.src='<?= e(url('assets/img/placeholder.svg')) ?>'"
           class="w-full h-full object-cover object-center" />
      <?php if ($discount > 0 && !$outOfStock): ?>
        <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full bg-brand text-white text-[10px] sm:text-[11px] font-semibold tracking-wide">-<?= $discount ?>%</span>
      <?php endif; ?>
      <?php if ($isOffer && !$outOfStock): ?>
        <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-charcoal text-white text-[10px] font-semibold tracking-wide flex items-center gap-0.5"><svg class="w-3 h-3 text-brand" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg>DEAL</span>
      <?php elseif ((int)$p['is_new_arrival'] && !$outOfStock): ?>
        <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded bg-ivory/90 text-[9px] uppercase tracking-wider text-charcoal/80 border border-taupe/30">New</span>
      <?php endif; ?>
      <?php if ($outOfStock): ?>
        <div class="absolute inset-0 bg-charcoal/50 flex items-center justify-center">
          <span class="px-3 py-1.5 rounded bg-ivory text-charcoal text-xs uppercase tracking-widest font-semibold">Sold Out</span>
        </div>
      <?php endif; ?>
    </a>
    <div class="p-3 sm:p-4">
      <div class="flex items-center justify-between text-[9px] sm:text-[10px] uppercase tracking-widest text-taupe mb-1">
        <span><?= e($p['category_name'] ?? '') ?></span>
      </div>
      <h3 class="text-[14px] sm:text-[15px] font-medium leading-snug text-charcoal group-hover:text-brandDark transition line-clamp-2 sm:line-clamp-1 min-h-[2.6em] sm:min-h-0">
        <a href="<?= e($href) ?>"><?= e($p['name']) ?></a>
      </h3>
      <div class="mt-1.5 sm:mt-2 flex flex-wrap items-baseline gap-x-2">
        <span class="price text-[16px] sm:text-lg text-charcoal"><?= money($price) ?></span>
        <?php if ($discount > 0): ?><span class="text-xs text-taupe line-through"><?= money($p['regular_price']) ?></span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="px-3 pb-3 sm:px-4 sm:pb-4">
    <?php if ($outOfStock): ?>
      <span class="block w-full <?= $btn ?> bg-beige text-taupe">Out of Stock</span>
    <?php elseif ((int)($p['variant_count'] ?? 0) > 0): ?>
      <a href="<?= e($href) ?>" class="block w-full <?= $btn ?> bg-white hover:bg-charcoal text-charcoal hover:text-white border border-charcoal">Select Options</a>
    <?php else: $data = 'data-name="' . e($p['name']) . '" data-price="' . $price . '" data-sku="' . e($p['sku']) . '"'; ?>
      <?php if ($isOffer): ?>
        <button type="button" data-quick-add="<?= (int)$p['id'] ?>" <?= $data ?> class="w-full <?= $btn ?> bg-charcoal text-white hover:bg-brandDark">+ Add to Cart</button>
      <?php else: ?>
        <button type="button" data-quick-add="<?= (int)$p['id'] ?>" <?= $data ?> class="w-full lg:hidden <?= $btn ?> bg-white hover:bg-charcoal text-charcoal hover:text-white border border-charcoal">+ Add to Cart</button>
        <div class="hidden lg:grid grid-cols-2 gap-2">
          <button type="button" data-quick-add="<?= (int)$p['id'] ?>" <?= $data ?> class="<?= $btn ?> bg-white hover:bg-beige text-charcoal border border-charcoal">Add to Cart</button>
          <button type="button" data-quick-buy="<?= (int)$p['id'] ?>" <?= $data ?> class="<?= $btn ?> bg-charcoal text-white hover:bg-brandDark">Order Now</button>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</article>
