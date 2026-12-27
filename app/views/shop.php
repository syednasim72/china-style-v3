<?php
/** @var string $mode all|category|new|best|offers  @var array|null $category */
$category = $category ?? null;
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$maxCeil = max_product_price();
$max = (int)($_GET['max'] ?? 0);
$max = ($max > 0 && $max < $maxCeil) ? $max : 0;
$sort = in_array($_GET['sort'] ?? '', ['featured', 'price-asc', 'price-desc', 'discount', 'newest'], true) ? $_GET['sort'] : 'featured';
$inStock = !empty($_GET['instock']);
$page = max(1, (int)($_GET['page'] ?? 1));

$filters = ['q' => $q, 'max_price' => $max, 'sort' => $sort, 'in_stock' => $inStock, 'page' => $page, 'per_page' => 24];
$pathNow = 'shop';
$nav = '';
if ($mode === 'category') {
    $filters['category_id'] = $category['id'];
    $title = $category['name'];
    $sub = $category['description'] ?: 'Curated pieces from our ' . $category['name'] . ' collection.';
    $pathNow = 'category/' . $category['slug'];
    $nav = 'cat:' . $category['slug'];
} elseif ($mode === 'new') {
    $filters['flag'] = 'new';
    $title = 'New Arrivals';
    $sub = 'Freshly curated statement pieces from our latest drop.';
    $pathNow = 'new-arrivals';
    $nav = 'new';
} elseif ($mode === 'offers') {
    $filters['flag'] = 'offer';
    if ($category) {
        $filters['category_id'] = $category['id'];
    }
    $title = setting('offer_title') ?: 'Hot Deals';
    $sub = setting('offer_subtitle');
    $pathNow = 'offers';
    $nav = 'offers';
    $rule = offer_rule();
    $dealCats = db_all('SELECT DISTINCT c.id, c.name, c.slug, c.sort_order FROM categories c JOIN products p ON p.category_id = c.id
        WHERE c.is_active = 1 AND p.is_published = 1 AND p.is_offer = 1 ORDER BY c.sort_order, c.name');
} elseif ($mode === 'best') {
    $filters['flag'] = 'best';
    $title = 'Best Sellers';
    $sub = 'Our most requested sunglasses and watches across Bangladesh.';
    $pathNow = 'best-sellers';
    $nav = 'best';
} else {
    $title = $q !== '' ? 'Search: “' . $q . '”' : 'All Fashion Accessories';
    $sub = 'Explore our complete showcase of sunglasses and minimalist wristwatches.';
}
$result = products_query($filters);
$cats = catalog_categories();

$qs = function (array $override = []) use ($q, $max, $sort, $inStock, $mode, $category): string {
    $p = array_filter(array_merge(['cat' => $mode === 'offers' && $category ? $category['slug'] : '', 'q' => $q, 'max' => $max ?: '', 'sort' => $sort !== 'featured' ? $sort : '', 'instock' => $inStock ? '1' : ''], $override), fn($v) => $v !== '' && $v !== null);
    return $p ? '?' . http_build_query($p) : '';
};
$canonical = abs_url($pathNow) . ($result['page'] > 1 ? '?page=' . $result['page'] : '');
view('partials/header', ['meta' => [
    'title' => $title . ' | ' . setting('store_name'),
    'description' => $sub,
    'canonical' => $canonical,
    'nav' => $nav,
    'noindex' => $q !== '' || $max || $inStock || $sort !== 'featured',
]]);
$pill = fn(bool $on) => 'flex-shrink-0 whitespace-nowrap px-3.5 py-2 rounded-full lg:rounded-lg text-[11px] lg:text-xs uppercase tracking-wider font-medium transition border lg:border-0 ' . ($on ? 'bg-charcoal text-ivory border-charcoal' : 'bg-softwhite lg:bg-ivory text-charcoal border-taupe/30 hover:bg-beige');
?>
<section>
  <?php if ($mode === 'offers'): ?>
  <div class="bg-[#E8890C] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-12 flex items-end justify-between gap-4">
      <div>
        <p class="text-[11px] sm:text-xs tracking-[0.2em] font-semibold text-white/85">LIMITED OFFER</p>
        <h1 class="font-editorial text-[30px] sm:text-5xl leading-tight flex items-center gap-2">
          <svg class="w-7 h-7 sm:w-10 sm:h-10" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg><?= e($title) ?>
        </h1>
        <?php if ($sub): ?><p class="text-sm sm:text-base text-white/95 mt-1"><?= e($sub) ?></p><?php endif; ?>
      </div>
      <p class="text-[11px] sm:text-xs font-medium text-white/90 whitespace-nowrap"><?= (int)$result['total'] ?> deals</p>
    </div>
  </div>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
    <?php if ($rule['active']): ?>
      <div class="p-3.5 sm:p-4 rounded-xl bg-cream border border-brand/40 text-[13px] sm:text-sm text-[#7a4b08] flex items-start gap-2">
        <svg class="w-5 h-5 flex-shrink-0 text-brandDark" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v.01M11 12h1v4h1"/></svg>
        <span><?= e(offer_text('offer_notice', ['min' => $rule['min']])) ?></span>
      </div>
    <?php endif; ?>
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 sm:mx-0 sm:px-0 mt-4">
      <a href="<?= e(url('offers')) ?>" class="<?= $pill(!$category) ?>">All deals</a>
      <?php foreach ($dealCats as $dc): ?>
        <a href="<?= e(url('offers') . '?cat=' . rawurlencode($dc['slug'])) ?>" class="<?= $pill($category && (int)$category['id'] === (int)$dc['id']) ?>"><?= e($dc['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($result['items']): ?>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mt-4 sm:mt-6 pb-10">
        <?php foreach ($result['items'] as $p) { view('partials/product_card', ['p' => $p]); } ?>
      </div>
      <?php if ($result['pages'] > 1): ?>
      <nav class="flex justify-center gap-2 pb-10" aria-label="Pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
          <a href="<?= e(url('offers') . $qs(['page' => $i > 1 ? $i : ''])) ?>" class="w-10 h-10 flex items-center justify-center rounded-lg text-xs font-semibold <?= $i === $result['page'] ? 'bg-charcoal text-ivory' : 'bg-softwhite border border-taupe/30 hover:bg-beige' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="text-center py-14 my-6 bg-softwhite rounded-xl border border-taupe/20 px-6">
        <p class="font-editorial text-xl text-charcoal mb-2">New deals are coming soon</p>
        <p class="text-sm text-charcoal/70 mb-5">Follow us on Facebook to hear about the next offer first.</p>
        <a href="<?= e(url('shop')) ?>" class="inline-block px-6 py-3 bg-charcoal text-ivory text-xs uppercase tracking-widest rounded-lg">Shop all products</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php view('partials/footer'); return; endif; ?>
  <div class="bg-beige border-b border-taupe/20 py-5 sm:py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <nav class="hidden sm:flex items-center space-x-2 text-xs text-taupe uppercase tracking-widest mb-3" aria-label="Breadcrumb">
        <a href="<?= e(url()) ?>" class="hover:text-charcoal">Home</a><span>/</span><span class="text-charcoal font-medium"><?= e($mode === 'all' ? 'Collection' : $title) ?></span>
      </nav>
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-1.5 sm:gap-4">
        <div>
          <h1 class="font-editorial text-[26px] leading-tight sm:text-5xl text-charcoal"><?= e($title) ?></h1>
          <p class="hidden sm:block text-sm text-charcoal/75 mt-2 max-w-xl"><?= e($sub) ?></p>
        </div>
        <div class="text-[11px] sm:text-xs uppercase tracking-widest text-charcoal/70 font-medium">Showing <span class="text-charcoal font-bold"><?= (int)$result['total'] ?></span> Products</div>
      </div>
    </div>
  </div>

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
    <div class="lg:bg-softwhite lg:p-4 lg:rounded-xl lg:border lg:border-taupe/20 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 lg:gap-4">
      <div class="flex lg:flex-wrap items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 lg:mx-0 lg:px-0">
        <a href="<?= e(url('shop') . $qs()) ?>" class="<?= $pill($mode === 'all') ?>">All</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= e(url('category/' . $c['slug']) . $qs()) ?>" class="<?= $pill($mode === 'category' && $category['id'] == $c['id']) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('new-arrivals') . $qs()) ?>" class="<?= $pill($mode === 'new') ?>">New Arrivals</a>
        <a href="<?= e(url('best-sellers') . $qs()) ?>" class="<?= $pill($mode === 'best') ?>">Best Sellers</a>
      </div>
      <button type="button" data-filter-toggle aria-expanded="<?= ($q !== '' || $max || $inStock || $sort !== 'featured') ? 'true' : 'false' ?>" class="lg:hidden w-full flex items-center justify-between px-4 py-3 rounded-lg bg-softwhite border border-taupe/30 text-xs uppercase tracking-wider font-semibold">
        <span class="flex items-center gap-2"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 4h18M6 12h12M10 20h4"/></svg>Filter &amp; Sort<?php $nf = ($q !== '' ? 1 : 0) + ($max ? 1 : 0) + ($inStock ? 1 : 0) + ($sort !== 'featured' ? 1 : 0); echo $nf ? ' <span class="px-1.5 py-0.5 rounded-full bg-charcoal text-ivory text-[10px]">' . $nf . '</span>' : ''; ?></span>
        <span aria-hidden="true">▾</span>
      </button>
      <form method="get" action="<?= e(url($pathNow)) ?>" data-filter-form class="<?= ($q !== '' || $max || $inStock || $sort !== 'featured') ? 'grid' : 'hidden' ?> lg:flex grid-cols-2 lg:flex-nowrap items-center gap-3 bg-softwhite lg:bg-transparent p-3 lg:p-0 rounded-lg border lg:border-0 border-taupe/30">
        <input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Filter by keyword..." aria-label="Keyword"
               class="col-span-2 flex-grow lg:w-44 pl-3 pr-3 py-2.5 lg:py-2 bg-ivory border border-taupe/30 rounded-lg text-xs text-charcoal focus:outline-none focus:border-charcoal" />
        <div class="col-span-2 flex items-center justify-between lg:justify-start gap-2 bg-ivory px-3 py-2 lg:py-1.5 rounded-lg border border-taupe/25">
          <label for="price-range" class="text-[11px] text-charcoal/80 whitespace-nowrap">Max: <span data-price-label class="font-semibold text-charcoal"><?= money($max ?: $maxCeil) ?></span></label>
          <input type="range" id="price-range" name="max" min="0" max="<?= $maxCeil ?>" step="50" value="<?= $max ?: $maxCeil ?>" data-max-ceil="<?= $maxCeil ?>" class="w-40 lg:w-24 accent-charcoal cursor-pointer" />
        </div>
        <label class="inline-flex items-center gap-1.5 text-xs text-charcoal cursor-pointer whitespace-nowrap px-2">
          <input type="checkbox" name="instock" value="1" <?= $inStock ? 'checked' : '' ?> class="rounded accent-charcoal" /><span>In Stock</span>
        </label>
        <select name="sort" aria-label="Sort" class="px-3 py-2.5 lg:py-2 bg-ivory border border-taupe/30 rounded-lg text-xs text-charcoal focus:outline-none focus:border-charcoal">
          <?php foreach (['featured' => 'Sort: Featured', 'newest' => 'Newest', 'price-asc' => 'Price: Low to High', 'price-desc' => 'Price: High to Low', 'discount' => 'Biggest Discount'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="px-3 py-2 rounded-lg bg-charcoal text-ivory text-xs">Apply</button></noscript>
      </form>
    </div>

    <?php if ($result['items']): ?>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mt-4 sm:mt-8">
        <?php foreach ($result['items'] as $p) { view('partials/product_card', ['p' => $p]); } ?>
      </div>
      <?php if ($result['pages'] > 1): ?>
      <nav class="flex justify-center gap-2 mt-10" aria-label="Pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
          <a href="<?= e(url($pathNow) . $qs(['page' => $i > 1 ? $i : ''])) ?>" class="w-10 h-10 flex items-center justify-center rounded-lg text-xs font-semibold <?= $i === $result['page'] ? 'bg-charcoal text-ivory' : 'bg-softwhite border border-taupe/30 hover:bg-beige' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="text-center py-16 bg-softwhite rounded-xl border border-taupe/20 my-8 p-6">
        <p class="font-editorial text-2xl text-charcoal mb-2">No Matching Pieces Found</p>
        <p class="text-sm text-charcoal/70 max-w-md mx-auto mb-6">We couldn't find any accessories matching your filters. Try a higher price range or a different search term.</p>
        <a href="<?= e(url('shop')) ?>" class="inline-block px-6 py-3 bg-charcoal text-ivory text-xs uppercase tracking-widest rounded-lg hover:bg-bronze transition">Reset All Filters</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php view('partials/footer'); ?>
