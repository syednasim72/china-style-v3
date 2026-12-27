<?php
/** @var array $meta  title, description, canonical, image, schema(list), noindex, nav */
$S = settings_all();
$storeName = $S['store_name'];
$title = $meta['title'] ?? ($S['meta_title'] ?: $storeName);
$desc = $meta['description'] ?? $S['meta_description'];
$canonical = $meta['canonical'] ?? abs_url(ltrim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/', strlen(base_path())), '/'));
$ogImage = $meta['image'] ?? (str_starts_with((string)$S['hero_image'], 'uploads/') ? abs_url($S['hero_image']) : abs_url('assets/img/og-image.jpg'));
$nav = $meta['nav'] ?? '';
$navCategories = catalog_categories();
$wa = whatsapp_link($S['whatsapp_message'] ?: 'Hello China Style, I would like to know more about your products.');
$topbar = topbar_messages();
$hasDeals = offer_product_count() > 0;
$pixel = preg_replace('/[^0-9]/', '', $S['meta_pixel_id']) ?? '';
$ga4 = preg_match('/^G-[A-Z0-9]{4,20}$/', $S['ga4_id']) ? $S['ga4_id'] : '';
$orgSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'OnlineStore',
    'name' => $storeName,
    'url' => abs_url(),
    'description' => $S['meta_description'],
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD'],
    'currenciesAccepted' => 'BDT',
    'paymentAccepted' => implode(', ', array_keys(enabled_payment_methods())),
];
if ($S['contact_phone']) {
    $orgSchema['telephone'] = $S['contact_phone'];
}
$sameAs = array_values(array_filter([$S['facebook_url'], $S['instagram_url'], $S['tiktok_url']]));
if ($sameAs) {
    $orgSchema['sameAs'] = $sameAs;
}
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e(str_limit($desc, 300)) ?>" />
  <link rel="canonical" href="<?= e($canonical) ?>" />
  <?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex,nofollow" /><?php endif; ?>
  <meta property="og:site_name" content="<?= e($storeName) ?>" />
  <meta property="og:title" content="<?= e($title) ?>" />
  <meta property="og:description" content="<?= e(str_limit($desc, 300)) ?>" />
  <meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>" />
  <meta property="og:url" content="<?= e($canonical) ?>" />
  <meta property="og:image" content="<?= e($ogImage) ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>" />
  <meta name="theme-color" content="#E8890C" />
  <link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="48x48" />
  <link rel="icon" href="<?= e(asset('assets/img/favicon-32.png')) ?>" type="image/png" sizes="32x32" />
  <link rel="apple-touch-icon" href="<?= e(asset('assets/img/apple-touch-icon.png')) ?>" />
  <link rel="manifest" href="<?= e(url('site.webmanifest')) ?>" />

  <link rel="preload" href="<?= e(url('assets/fonts/inter-var-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= e(url('assets/fonts/poppins-latin-600-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">

  <script type="application/ld+json"><?= js_json($orgSchema) ?></script>
  <?php foreach (($meta['schema'] ?? []) as $sc): ?>
  <script type="application/ld+json"><?= js_json($sc) ?></script>
  <?php endforeach; ?>

  <script>
    window.CS = <?= js_json([
        'base' => base_path(),
        'csrf' => csrf_token(),
        'storeName' => $storeName,
        'feeInside' => (int)$S['fee_inside'],
        'feeOutside' => (int)$S['fee_outside'],
    ]) ?>;
  </script>
  <?php if ($pixel !== ''): ?>
  <script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', <?= js_json($pixel) ?>); fbq('track', 'PageView');
  </script>
  <?php endif; ?>
  <?php if ($ga4 !== ''): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga4) ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',<?= js_json($ga4) ?>);</script>
  <?php endif; ?>
</head>
<body class="min-h-screen flex flex-col bg-ivory text-charcoal font-sans antialiased selection:bg-charcoal selection:text-ivory <?= e($meta['body_class'] ?? '') ?>">

  <!-- ORANGE OFFER BAR: rotating messages (each can link somewhere) + WhatsApp + Facebook -->
  <div class="bg-[#E8890C] text-white no-print">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-9 sm:h-10 flex items-center justify-between gap-3">
      <div class="hidden lg:flex items-center gap-3 text-[12px] text-white/95 whitespace-nowrap w-56">
        <?php if ($S['contact_phone']): ?>
          <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $S['contact_phone'])) ?>" class="hover:underline flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg><?= e($S['contact_phone']) ?></a>
          <span aria-hidden="true">·</span>
        <?php endif; ?>
        <a href="<?= e(url('track')) ?>" class="hover:underline">Track order</a>
      </div>
      <div class="relative flex-1 min-w-0 h-full overflow-hidden" data-topbar>
        <?php foreach ($topbar as $i => $m): ?>
          <?php $tag = $m['href'] ? 'a' : 'p'; ?>
          <<?= $tag ?><?= $m['href'] ? ' href="' . e($m['href']) . '"' : '' ?> data-topbar-msg class="absolute inset-0 flex items-center lg:justify-center text-[12px] sm:text-[13px] font-semibold whitespace-nowrap overflow-hidden text-ellipsis transition-all duration-500 <?= $m['href'] ? 'underline underline-offset-[3px] decoration-white/60 hover:decoration-white' : '' ?> <?= $i === 0 ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3 pointer-events-none' ?>">
            <span class="truncate"><?= e($m['text']) ?></span>
          </<?= $tag ?>>
        <?php endforeach; ?>
      </div>
      <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0 lg:w-56 lg:justify-end">
        <?php if ($wa): ?>
          <a href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" class="inline-flex items-center gap-1 h-7 sm:h-7 w-7 sm:w-auto sm:px-2.5 justify-center rounded-full bg-white text-[#128C7E] text-[12px] font-semibold hover:bg-white/90 transition">
            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z' ?>"/></svg><span class="hidden sm:inline">WhatsApp</span>
          </a>
        <?php endif; ?>
        <?php if ($S['facebook_url']): ?>
          <a href="<?= e($S['facebook_url']) ?>" target="_blank" rel="noopener" aria-label="Facebook page" class="inline-flex items-center gap-1 h-7 w-7 sm:w-auto sm:px-2.5 justify-center rounded-full bg-white text-[#1877F2] text-[12px] font-semibold hover:bg-white/90 transition">
            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z' ?>"/></svg><span class="hidden sm:inline">Facebook</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- STICKY EDITORIAL NAVIGATION HEADER -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-taupe/20 transition-all no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-[60px] sm:h-[72px]">
        <div class="flex items-center lg:hidden space-x-2">
          <button type="button" data-menu-open aria-label="Open menu" class="p-2 -ml-2 text-charcoal hover:text-bronze transition rounded-lg">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h12"/></svg>
          </button>
          <button type="button" data-search-toggle aria-label="Search" class="p-2 text-charcoal hover:text-bronze transition rounded-lg">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
          </button>
        </div>

        <div class="flex-shrink-0 flex items-center">
          <a href="<?= e(url()) ?>" class="text-left group focus:outline-none">
            <?php if ($S['logo']): ?>
              <img src="<?= e(img_url($S['logo'])) ?>" alt="<?= e($storeName) ?>" class="h-10 sm:h-12 w-auto" fetchpriority="high">
            <?php else: ?>
              <img src="<?= e(asset('assets/img/logo-header.png')) ?>" alt="<?= e($storeName) ?> — <?= e($S['store_tagline']) ?>" width="420" height="132" class="h-9 sm:h-11 w-auto" fetchpriority="high">
            <?php endif; ?>
          </a>
        </div>

        <nav class="hidden lg:flex items-center space-x-5 xl:space-x-8 text-xs font-medium tracking-wider xl:tracking-widest uppercase whitespace-nowrap" aria-label="Main">
          <a href="<?= e(url()) ?>" class="py-2 hover:text-bronze border-b-2 <?= $nav === 'home' ? 'border-charcoal' : 'border-transparent' ?> transition">Home</a>
          <?php if ($hasDeals): ?>
            <a href="<?= e(url('offers')) ?>" class="py-2 text-brandDark hover:text-charcoal border-b-2 <?= $nav === 'offers' ? 'border-brand' : 'border-transparent' ?> transition flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg><?= e($S['offer_title']) ?></a>
          <?php endif; ?>
          <?php foreach ($navCategories as $c): ?>
            <a href="<?= e(url('category/' . $c['slug'])) ?>" class="py-2 hover:text-bronze border-b-2 <?= $nav === 'cat:' . $c['slug'] ? 'border-charcoal' : 'border-transparent' ?> transition"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
          <a href="<?= e(url('new-arrivals')) ?>" class="py-2 hover:text-bronze border-b-2 <?= $nav === 'new' ? 'border-charcoal' : 'border-transparent' ?> transition">New Arrivals</a>
          <a href="<?= e(url('best-sellers')) ?>" class="py-2 hover:text-bronze border-b-2 <?= $nav === 'best' ? 'border-charcoal' : 'border-transparent' ?> transition">Best Sellers</a>
        </nav>

        <div class="flex items-center space-x-2 sm:space-x-4">
          <button type="button" data-search-toggle aria-label="Search products" class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-full bg-beige/70 hover:bg-beige text-charcoal text-xs transition">
            <svg class="w-4 h-4 text-charcoal/80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
            <span class="text-charcoal/70 pr-1">Search...</span>
          </button>
          <button type="button" data-cart-open aria-label="Shopping bag" class="relative inline-flex items-center gap-2 h-11 px-3 sm:px-4 rounded-full bg-charcoal text-white hover:bg-brandDark transition shadow-sm">
            <svg class="w-[22px] h-[22px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            <span class="hidden sm:inline text-[13px] font-semibold">Bag</span>
            <span data-cart-count class="absolute -top-1.5 -right-1.5 min-w-[22px] h-[22px] px-1 rounded-full bg-brand text-charcoal border-2 border-white text-[11px] font-bold flex items-center justify-center">0</span>
          </button>
        </div>
      </div>
    </div>

    <div id="header-search-bar" class="hidden border-t border-taupe/20 bg-softwhite">
      <div class="max-w-4xl mx-auto px-4 py-4">
        <form action="<?= e(url('shop')) ?>" method="get" class="relative flex items-center" role="search">
          <svg class="w-5 h-5 text-taupe absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
          <input type="search" name="q" id="global-search-input" autocomplete="off" maxlength="80" placeholder="Search bags, sunglasses, watches..." class="w-full pl-11 pr-24 py-3 bg-ivory border border-taupe/30 rounded-lg text-sm text-charcoal placeholder-taupe focus:outline-none focus:border-charcoal transition" />
          <button type="submit" class="absolute right-2 px-4 py-1.5 bg-charcoal text-ivory text-xs uppercase tracking-wider rounded-md hover:bg-brandDark transition">Search</button>
        </form>
        <div id="live-search-results" class="mt-3 hidden divide-y divide-beige max-h-72 overflow-y-auto"></div>
      </div>
    </div>
  </header>

  <!-- MOBILE NAVIGATION DRAWER -->
  <div id="mobile-menu-backdrop" data-menu-close class="fixed inset-0 bg-charcoal/50 z-50 hidden no-print"></div>
  <aside id="mobile-menu-drawer" class="fixed top-0 left-0 bottom-0 w-[82vw] max-w-xs bg-ivory z-50 transform -translate-x-full transition-transform duration-300 flex flex-col justify-between border-r border-taupe/30 no-print" aria-label="Menu">
    <div>
      <div class="p-5 flex items-center justify-between border-b border-taupe/20">
        <div>
          <img src="<?= e(asset('assets/img/logo-header.png')) ?>" alt="<?= e($storeName) ?>" width="420" height="132" class="h-9 w-auto">
        </div>
        <button type="button" data-menu-close class="p-2 text-charcoal hover:text-bronze rounded-lg" aria-label="Close menu">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <nav class="p-5 space-y-1 text-sm font-medium tracking-wider uppercase">
        <a href="<?= e(url()) ?>" class="w-full py-3 px-3 rounded-lg hover:bg-beige transition flex items-center justify-between"><span>Home</span><span class="text-taupe">→</span></a>
        <?php if ($hasDeals): ?>
          <a href="<?= e(url('offers')) ?>" class="w-full py-3 px-3 rounded-lg bg-brand/15 text-brandDark hover:bg-brand/25 transition flex items-center justify-between"><span><?= e($S['offer_title']) ?></span><span class="text-[10px] px-2 py-0.5 rounded-full bg-brand text-white">SALE</span></a>
        <?php endif; ?>
        <?php foreach ($navCategories as $c): ?>
          <a href="<?= e(url('category/' . $c['slug'])) ?>" class="w-full py-3 px-3 rounded-lg hover:bg-beige transition flex items-center justify-between">
            <span><?= e($c['name']) ?></span><span class="text-xs text-taupe"><?= str_pad((string)(int)$c['product_count'], 2, '0', STR_PAD_LEFT) ?> Styles</span>
          </a>
        <?php endforeach; ?>
        <a href="<?= e(url('new-arrivals')) ?>" class="w-full py-3 px-3 rounded-lg hover:bg-beige transition flex items-center justify-between"><span>New Arrivals</span><span class="text-taupe">→</span></a>
        <a href="<?= e(url('best-sellers')) ?>" class="w-full py-3 px-3 rounded-lg hover:bg-beige transition flex items-center justify-between"><span>Best Sellers</span><span class="text-taupe">→</span></a>
        <div class="pt-4 mt-4 border-t border-taupe/20 space-y-2">
          <a href="<?= e(url('track')) ?>" class="block py-2.5 px-3 rounded-lg text-xs text-charcoal/80 hover:bg-beige transition">Track Your Order</a>
          <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="block py-2.5 px-3 rounded-lg text-xs text-charcoal/80 hover:bg-beige transition">WhatsApp Support</a><?php endif; ?>
        </div>
      </nav>
    </div>
    <div class="p-5 bg-beige/60 border-t border-taupe/20 text-xs text-charcoal/80 space-y-1">
      <p class="font-medium text-charcoal">Need Style Assistance?</p>
      <p>Cash on Delivery across all 64 districts of Bangladesh.</p>
    </div>
  </aside>

  <main class="flex-grow">
  <?php foreach (flashes() as $fl): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
      <div class="p-3 rounded-lg text-sm <?= $fl['type'] === 'error' ? 'bg-rose-50 text-rose-900 border border-rose-200' : 'bg-emerald-50 text-emerald-900 border border-emerald-200' ?>"><?= e($fl['message']) ?></div>
    </div>
  <?php endforeach; ?>
