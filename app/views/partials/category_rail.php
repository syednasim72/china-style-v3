<?php
/** Shop-by-category rail: white rounded cards, label underneath, orange arrows on desktop, swipe on phones. */
$categories = $categories ?? [];
if (!$categories) {
    return;
}
$dealCount = offer_product_count();
$dealPct = $dealCount ? offer_max_discount() : 0;
$allImg = db_val('SELECT main_image FROM products WHERE is_published = 1 AND main_image IS NOT NULL ORDER BY is_bestseller DESC, is_featured DESC, id DESC LIMIT 1');
?>
<section class="order-first md:order-none bg-softwhite md:bg-transparent border-b md:border-0 border-taupe/15" aria-labelledby="shop-cat-title">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-4 md:pt-14 md:pb-6">
    <div class="flex items-end justify-between mb-3 md:mb-6">
      <h2 id="shop-cat-title" class="font-editorial text-[17px] md:text-3xl text-charcoal">Shop by Category</h2>
      <a href="<?= e(url('shop')) ?>" class="text-xs md:text-sm font-medium text-charcoal/70 hover:text-brandDark">View all →</a>
    </div>
    <div class="relative" data-rail>
      <button type="button" data-rail-prev aria-label="Previous categories" class="hidden md:flex absolute -left-4 lg:-left-5 top-[38%] -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-brand text-white items-center justify-center shadow-md hover:bg-brandDark transition disabled:opacity-0 disabled:pointer-events-none">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      </button>
      <div data-rail-track class="flex gap-3 md:gap-5 overflow-x-auto no-scrollbar snap-x snap-mandatory scroll-smooth -mx-4 px-4 scroll-pl-4 md:mx-0 md:px-0 md:scroll-pl-0 pb-1">
        <?php if ($dealCount): ?>
        <a href="<?= e(url('offers')) ?>" class="group flex-shrink-0 snap-start w-[29%] sm:w-[22%] md:w-[calc((100%-3.75rem)/4)] lg:w-[calc((100%-6.25rem)/6)] text-center">
          <span class="flex flex-col items-center justify-center aspect-square rounded-2xl bg-[#E8890C] text-white shadow-[0_2px_10px_rgba(232,137,12,0.35)] group-hover:-translate-y-0.5 transition duration-300">
            <svg class="w-9 h-9 md:w-12 md:h-12" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg>
            <span class="mt-1 text-[11px] md:text-[13px] font-bold tracking-wide"><?= $dealPct > 0 ? 'UP TO ' . $dealPct . '%' : 'OFFERS' ?></span>
          </span>
          <span class="block mt-2 md:mt-3 text-[12px] md:text-[15px] font-semibold text-brandDark leading-tight"><?= e(setting('offer_title') ?: 'Hot Deals') ?></span>
        </a>
        <?php endif; ?>
        <?php foreach ($categories as $c):
            $img = $catImages[$c['id']] ?? ['path' => null, 'own' => false];
        ?>
        <a href="<?= e(url('category/' . $c['slug'])) ?>" class="group flex-shrink-0 snap-start w-[29%] sm:w-[22%] md:w-[calc((100%-3.75rem)/4)] lg:w-[calc((100%-6.25rem)/6)] text-center">
          <span class="block aspect-square rounded-2xl bg-white border border-charcoal/[0.06] shadow-[0_2px_10px_rgba(0,0,0,0.06)] overflow-hidden group-hover:shadow-[0_6px_18px_rgba(0,0,0,0.10)] group-hover:-translate-y-0.5 transition duration-300">
            <img src="<?= e(img_url($img['path'], 'sm')) ?>" alt="<?= e($c['name']) ?>" loading="lazy" width="300" height="300"
                 class="w-full h-full <?= $img['own'] ? 'object-contain p-2.5 md:p-4' : 'object-cover' ?>">
          </span>
          <span class="block mt-2 md:mt-3 text-[12px] md:text-[15px] font-medium text-charcoal leading-tight group-hover:text-brandDark transition"><?= e($c['name']) ?></span>
        </a>
        <?php endforeach; ?>
        <a href="<?= e(url('shop')) ?>" class="group flex-shrink-0 snap-start w-[29%] sm:w-[22%] md:w-[calc((100%-3.75rem)/4)] lg:w-[calc((100%-6.25rem)/6)] text-center">
          <span class="relative block aspect-square rounded-2xl bg-white border border-charcoal/[0.06] shadow-[0_2px_10px_rgba(0,0,0,0.06)] overflow-hidden group-hover:-translate-y-0.5 transition duration-300">
            <?php if ($allImg): ?><img src="<?= e(img_url($allImg, 'sm')) ?>" alt="" loading="lazy" class="w-full h-full object-cover opacity-40"><?php endif; ?>
            <span class="absolute inset-0 flex items-center justify-center"><span class="w-11 h-11 md:w-14 md:h-14 rounded-full bg-brand text-white flex items-center justify-center shadow">
              <svg class="w-5 h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg></span></span>
          </span>
          <span class="block mt-2 md:mt-3 text-[12px] md:text-[15px] font-medium text-charcoal leading-tight">All Products</span>
        </a>
      </div>
      <button type="button" data-rail-next aria-label="Next categories" class="hidden md:flex absolute -right-4 lg:-right-5 top-[38%] -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-brand text-white items-center justify-center shadow-md hover:bg-brandDark transition disabled:opacity-0 disabled:pointer-events-none">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
  </div>
</section>
