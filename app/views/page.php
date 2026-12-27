<?php
/** @var string $title @var string $body @var string $slug */
view('partials/header', ['meta' => ['title' => $title . ' | ' . setting('store_name'), 'description' => str_limit(preg_replace('/\s+/', ' ', $body), 160), 'canonical' => abs_url('page/' . $slug)]]);
?>
<section class="max-w-3xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
  <nav class="flex items-center space-x-2 text-xs text-taupe uppercase tracking-widest mb-3" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>" class="hover:text-charcoal">Home</a><span>/</span><span class="text-charcoal font-medium"><?= e($title) ?></span>
  </nav>
  <h1 class="font-editorial text-3xl sm:text-4xl text-charcoal mb-6"><?= e($title) ?></h1>
  <div class="bg-softwhite p-6 sm:p-8 rounded-2xl border border-taupe/25 text-sm text-charcoal/85 leading-relaxed space-y-3">
    <?php foreach (preg_split('/\n\s*\n|\n/', trim($body)) as $para): if (trim($para) === '') continue; ?>
      <p><?= e($para) ?></p>
    <?php endforeach; ?>
  </div>
</section>
<?php view('partials/footer'); ?>
