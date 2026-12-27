<?php view('partials/header', ['meta' => ['title' => 'Page not found | ' . setting('store_name'), 'noindex' => true]]); ?>
<section class="max-w-xl mx-auto px-4 py-24 text-center">
  <p class="text-[11px] uppercase tracking-widest2 text-bronze font-semibold mb-2">Error 404</p>
  <h1 class="font-editorial text-3xl sm:text-4xl text-charcoal mb-3">This page has stepped out.</h1>
  <p class="text-sm text-charcoal/75 mb-8">The page you are looking for may have moved or the product is no longer available.</p>
  <div class="flex flex-col sm:flex-row gap-3 justify-center">
    <a href="<?= e(url('shop')) ?>" class="px-7 py-3.5 bg-charcoal text-ivory text-xs uppercase tracking-widest rounded-lg hover:bg-bronze transition">Shop Collection</a>
    <a href="<?= e(url()) ?>" class="px-7 py-3.5 bg-softwhite border border-charcoal/20 text-xs uppercase tracking-widest rounded-lg hover:bg-beige transition">Home</a>
  </div>
</section>
<?php view('partials/footer'); ?>
