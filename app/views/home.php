<?php
$S = settings_all();
$categories = catalog_categories();
$newArrivals = products_by_flag('new', 8);
$bestSellers = products_by_flag('best', 8);
$deals = products_by_flag('offer', 8);
$featured = products_by_flag('featured', 1)[0] ?? null;
$reviews = published_reviews(6);
$gallery = products_query(['per_page' => 4, 'sort' => 'newest'])['items'];
$heroLines = explode("\n", $S['hero_heading']);
// Category cards use the category's own photo, otherwise a real product photo from that category.
// Empty categories without a photo are hidden so visitors never land on an empty page.
$catImages = [];
$shopCategories = [];
foreach ($categories as $c) {
    $own = $c['image'] ?: null;
    $fromProduct = $own ? null : (db_val('SELECT main_image FROM products WHERE category_id = ? AND is_published = 1 AND main_image IS NOT NULL ORDER BY is_featured DESC, is_bestseller DESC, id LIMIT 1', [$c['id']]) ?: null);
    if (!$own && !$fromProduct && (int)$c['product_count'] === 0) {
        continue;
    }
    $catImages[$c['id']] = ['path' => $own ?: $fromProduct, 'own' => (bool)$own];
    $shopCategories[] = $c;
}
view('partials/header', ['meta' => ['nav' => 'home', 'title' => $S['meta_title'], 'canonical' => abs_url()]]);
?>
<div class="flex flex-col">
<!-- EDITORIAL HERO -->
<section class="relative bg-beige overflow-hidden">
  <div class="max-w-7xl mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-12 lg:min-h-[640px] items-center">
      <div class="lg:col-span-6 px-4 sm:px-6 lg:px-12 py-6 sm:py-14 lg:py-20 z-10 order-2 lg:order-1">
        <?php if ($S['hero_badge']): ?>
        <div class="hidden sm:inline-flex items-center gap-2 px-3 py-1 rounded-full bg-softwhite/80 border border-taupe/30 text-[11px] uppercase tracking-widest2 text-charcoal mb-6">
          <span class="w-1.5 h-1.5 rounded-full bg-bronze"></span><span><?= e($S['hero_badge']) ?></span>
        </div>
        <?php endif; ?>
        <h1 class="font-editorial text-[28px] sm:text-5xl lg:text-6xl text-charcoal tracking-tight leading-[1.05] mb-2.5 sm:mb-5"><?= implode('<br>', array_map('e', $heroLines)) ?></h1>
        <p class="text-charcoal/80 text-sm sm:text-lg leading-relaxed max-w-xl mb-5 sm:mb-8 font-normal"><?= e($S['hero_text']) ?></p>
        <div class="grid grid-cols-2 sm:flex sm:flex-row sm:items-center gap-2.5 sm:gap-3.5">
          <a href="<?= e(url('shop')) ?>" class="px-3 sm:px-8 py-3.5 sm:py-4 bg-charcoal text-ivory text-[11px] sm:text-xs uppercase tracking-wider sm:tracking-widest font-medium rounded-lg hover:bg-bronze transition text-center shadow-sm"><span class="sm:hidden">SHOP NOW</span><span class="hidden sm:inline">SHOP COLLECTION</span></a>
          <a href="<?= e(url('new-arrivals')) ?>" class="px-3 sm:px-8 py-3.5 sm:py-4 bg-softwhite/90 text-charcoal border border-charcoal/20 text-[11px] sm:text-xs uppercase tracking-wider sm:tracking-widest font-medium rounded-lg hover:bg-charcoal hover:text-ivory transition text-center"><span class="sm:hidden">NEW IN</span><span class="hidden sm:inline">EXPLORE NEW ARRIVALS</span></a>
        </div>
        <div class="hidden sm:grid mt-10 pt-6 border-t border-taupe/25 grid-cols-3 gap-4 max-w-md text-xs">
          <div><span class="font-semibold text-charcoal block">Cash on Delivery</span><span class="text-charcoal/65 text-[11px]">Pay at your doorstep</span></div>
          <div><span class="font-semibold text-charcoal block">64 Districts</span><span class="text-charcoal/65 text-[11px]">Home delivery</span></div>
          <div><span class="font-semibold text-charcoal block">Curated Quality</span><span class="text-charcoal/65 text-[11px]">Checked before dispatch</span></div>
        </div>
      </div>
      <div class="lg:col-span-6 h-[250px] sm:h-[440px] lg:h-full relative order-1 lg:order-2 overflow-hidden">
        <img src="<?= e(img_url($S['hero_image'])) ?>" alt="<?= e($S['store_name']) ?> editorial" fetchpriority="high"
             onerror="this.onerror=null;this.src='<?= e(url('assets/img/placeholder.svg')) ?>'"
             class="w-full h-full object-cover object-center" />
        <?php if ($featured): ?>
        <a href="<?= e(product_url($featured)) ?>" class="absolute bottom-4 right-4 bg-ivory/90 backdrop-blur-md px-4 py-2.5 rounded-lg border border-taupe/25 shadow-sm max-w-xs hidden sm:block hover:bg-ivory">
          <p class="text-[10px] uppercase tracking-widest text-taupe">Featured Look</p>
          <p class="text-xs font-medium text-charcoal mt-0.5"><?= e($featured['name']) ?> • <?= money(product_price($featured)) ?></p>
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php view('partials/category_rail', ['categories' => $shopCategories, 'catImages' => $catImages]); ?>
</div>

<?php if ($deals): ?>
<!-- HOT DEALS -->
<section class="pt-6 sm:pt-14">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <?php view('partials/product_rail', ['title' => $S['offer_title'] ?: 'Hot Deals', 'subtitle' => $S['offer_subtitle'], 'items' => $deals, 'more' => url('offers'), 'accent' => true]); ?>
  </div>
</section>
<?php endif; ?>

<?php if ($newArrivals): ?>
<!-- NEW ARRIVALS -->
<section class="bg-softwhite py-8 sm:py-20 md:border-y border-b border-taupe/15">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between mb-4 sm:mb-10">
      <div>
        <span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-1.5">Just Landed</span>
        <h2 class="font-editorial text-2xl sm:text-4xl text-charcoal">New Arrivals</h2>
      </div>
      <a href="<?= e(url('new-arrivals')) ?>" class="text-[11px] sm:text-xs uppercase tracking-wider sm:tracking-widest font-medium text-charcoal hover:text-bronze border-b border-charcoal pb-1 transition whitespace-nowrap">View All New →</a>
    </div>
    <div class="flex lg:grid lg:grid-cols-4 gap-3 sm:gap-6 overflow-x-auto lg:overflow-visible snap-x snap-mandatory no-scrollbar -mx-4 px-4 scroll-pl-4 sm:mx-0 sm:px-0 sm:scroll-pl-0 pb-1">
      <?php foreach ($newArrivals as $p): ?><div class="w-[46%] sm:w-[31%] lg:w-auto flex-shrink-0 snap-start"><?php view('partials/product_card', ['p' => $p]); ?></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($bestSellers): ?>
<!-- BEST SELLERS -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-24">
  <div class="flex items-end justify-between mb-4 sm:mb-10">
    <div>
      <span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-1.5">Most Loved in Dhaka &amp; Beyond</span>
      <h2 class="font-editorial text-2xl sm:text-4xl text-charcoal">Best Sellers</h2>
    </div>
    <a href="<?= e(url('best-sellers')) ?>" class="text-[11px] sm:text-xs uppercase tracking-wider sm:tracking-widest font-medium text-charcoal hover:text-bronze border-b border-charcoal pb-1 transition whitespace-nowrap">Explore Best Sellers →</a>
  </div>
  <div class="flex lg:grid lg:grid-cols-4 gap-3 sm:gap-6 overflow-x-auto lg:overflow-visible snap-x snap-mandatory no-scrollbar -mx-4 px-4 scroll-pl-4 sm:mx-0 sm:px-0 sm:scroll-pl-0 pb-1">
    <?php foreach ($bestSellers as $p): ?><div class="w-[46%] sm:w-[31%] lg:w-auto flex-shrink-0 snap-start"><?php view('partials/product_card', ['p' => $p]); ?></div><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($S['promo_enabled'] === '1'): ?>
<!-- EDITORIAL CAMPAIGN BANNER -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8 sm:pb-24">
  <div class="rounded-2xl overflow-hidden bg-beige border border-taupe/25 grid grid-cols-1 lg:grid-cols-12 items-center">
    <div class="lg:col-span-6 h-52 sm:h-96 lg:h-[460px] editorial-img-wrap">
      <img src="<?= e(img_url($S['promo_image'])) ?>" alt="<?= e(str_replace("\n", ' ', $S['promo_heading'])) ?>" loading="lazy"
           onerror="this.onerror=null;this.src='<?= e(url('assets/img/placeholder.svg')) ?>'" class="w-full h-full object-cover" />
    </div>
    <div class="lg:col-span-6 p-5 sm:p-12 lg:p-16">
      <?php if ($S['promo_label']): ?><span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-3"><?= e($S['promo_label']) ?></span><?php endif; ?>
      <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-charcoal leading-tight mb-3 sm:mb-4"><?= nl2br_e($S['promo_heading']) ?></h2>
      <p class="text-charcoal/80 text-sm sm:text-base leading-relaxed mb-5 sm:mb-8 max-w-md"><?= e($S['promo_text']) ?></p>
      <?php if ($S['promo_button']): ?>
        <a href="<?= e(preg_match('#^https?://#', $S['promo_link']) ? $S['promo_link'] : url($S['promo_link'])) ?>" class="inline-block px-7 py-3.5 bg-charcoal text-ivory text-xs uppercase tracking-widest font-medium rounded-lg hover:bg-bronze transition"><?= e($S['promo_button']) ?></a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- TRUST PILLARS -->
<section class="bg-softwhite border-y border-taupe/20 py-6 sm:py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-8">
      <?php foreach ([
          ['Trendy Collections', 'Handpicked contemporary eyewear and wristwatches updated for every season.', 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z'],
          ['Affordable Fashion', 'Accessible luxury aesthetics priced thoughtfully for students and young professionals.', 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
          ['Cash on Delivery', 'Zero upfront risk. Receive your parcel at your doorstep and pay in cash upon delivery.', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
          ['Nationwide Delivery', 'Courier delivery to all 64 districts — Dhaka, Chattogram, Sylhet, Rajshahi, Khulna and beyond.', 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
      ] as [$t, $d, $icon]): ?>
      <div class="p-3 sm:p-5 rounded-xl bg-ivory border border-taupe/15 flex sm:block items-center gap-2.5">
        <div class="w-9 h-9 sm:w-10 sm:h-10 flex-shrink-0 rounded-lg bg-beige flex items-center justify-center text-charcoal sm:mb-4">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="<?= $icon ?>"/></svg>
        </div>
        <h3 class="font-editorial text-[13px] leading-tight sm:text-lg font-medium text-charcoal sm:mb-1"><?= e($t) ?></h3>
        <p class="hidden sm:block text-xs text-charcoal/70 leading-relaxed"><?= e($d) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($reviews): ?>
<!-- CUSTOMER REVIEWS (managed in Admin → Reviews) -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-20">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-4 sm:mb-10 gap-4">
    <div>
      <span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-1.5">From Our Customers</span>
      <h2 class="font-editorial text-2xl sm:text-4xl text-charcoal">Community Impressions</h2>
    </div>
  </div>
  <div class="flex md:grid md:grid-cols-3 gap-3 sm:gap-6 overflow-x-auto md:overflow-visible snap-x snap-mandatory no-scrollbar -mx-4 px-4 scroll-pl-4 md:mx-0 md:px-0">
    <?php foreach ($reviews as $r): ?>
    <div class="w-[82%] md:w-auto flex-shrink-0 snap-start p-5 sm:p-6 rounded-xl bg-softwhite border border-taupe/20 flex flex-col justify-between">
      <div>
        <div class="mb-3 text-xs tracking-widest text-bronze font-semibold" aria-label="<?= (int)$r['rating'] ?> out of 5 stars"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></div>
        <p class="text-sm text-charcoal/85 italic mb-4 leading-relaxed">“<?= e($r['body']) ?>”</p>
      </div>
      <div class="pt-3 border-t border-beige flex items-center justify-between text-xs gap-2">
        <span class="font-medium text-charcoal"><?= e($r['customer_name']) ?><?= $r['location'] ? ' — ' . e($r['location']) : '' ?></span>
        <span class="text-taupe text-right"><?= e($r['product_name']) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($gallery && ($S['instagram_url'] || $S['facebook_url'])): ?>
<!-- SOCIAL GALLERY -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8 sm:pb-20 <?= $reviews ? '' : 'pt-8 sm:pt-20' ?>">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-4 sm:mb-8">
    <div>
      <span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-1">Follow Us</span>
      <h2 class="font-editorial text-2xl sm:text-3xl text-charcoal">Styled Everywhere</h2>
    </div>
    <a href="<?= e($S['instagram_url'] ?: $S['facebook_url']) ?>" target="_blank" rel="noopener" class="text-xs uppercase tracking-widest text-charcoal hover:text-bronze border-b border-charcoal pb-0.5 mt-2 sm:mt-0 inline-block">Follow Our Visual Diary →</a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
    <?php foreach ($gallery as $g): ?>
    <a href="<?= e(product_url($g)) ?>" class="aspect-square rounded-xl overflow-hidden editorial-img-wrap relative group">
      <img src="<?= e(img_url($g['main_image'], 'sm')) ?>" alt="<?= e($g['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(url('assets/img/placeholder.svg')) ?>'" class="w-full h-full object-cover"/>
      <div class="absolute inset-0 bg-charcoal/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-ivory text-xs uppercase tracking-widest">Shop Now</div>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- NEWSLETTER -->
<section id="newsletter-section" class="bg-beige border-t border-taupe/25 py-10 sm:py-16">
  <div class="max-w-2xl mx-auto px-4 text-center">
    <span class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold block mb-2">Private List</span>
    <h2 class="font-editorial text-2xl sm:text-4xl text-charcoal mb-2 sm:mb-3">Stay in Style.</h2>
    <p class="text-sm text-charcoal/75 mb-6">Subscribe to receive early access to new eyewear drops, minimalist watch restocks, and seasonal Eid &amp; Pohela Boishakh offers.</p>
    <form data-newsletter class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
      <input type="email" name="email" required maxlength="190" placeholder="Enter your email address" aria-label="Email address"
             class="flex-grow px-4 py-3.5 rounded-lg bg-softwhite border border-taupe/35 text-sm text-charcoal focus:outline-none focus:border-charcoal" />
      <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
      <button type="submit" class="px-7 py-3.5 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest font-medium hover:bg-bronze transition">Subscribe</button>
    </form>
  </div>
</section>
<?php view('partials/footer'); ?>
