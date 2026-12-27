<?php
/** Horizontal product carousel: swipe on phones, orange arrows on desktop. */
$items = $items ?? [];
if (!$items) {
    return;
}
?>
<section class="<?= e($class ?? '') ?>" data-rail>
  <div class="flex items-end justify-between mb-4 sm:mb-7">
    <div>
      <h2 class="font-editorial text-xl sm:text-3xl <?= !empty($accent) ? 'text-brandDark flex items-center gap-1.5' : 'text-charcoal' ?>"><?php if (!empty($accent)): ?><svg class="w-5 h-5 sm:w-7 sm:h-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s5 4.5 5 10a5 5 0 01-10 0c0-2 1-3.5 1-3.5S9 11 11 11c0-4 1-9 1-9z"/></svg><?php endif; ?><?= e($title) ?></h2>
      <?php if (!empty($subtitle)): ?><p class="text-xs sm:text-sm text-charcoal/60 mt-1"><?= e($subtitle) ?></p><?php endif; ?>
    </div>
    <div class="flex items-center gap-2">
      <?php if (!empty($more)): ?><a href="<?= e($more) ?>" class="text-xs sm:text-sm font-medium text-charcoal/70 hover:text-brandDark mr-1">See all →</a><?php endif; ?>
    <div class="hidden md:flex gap-2">
      <button type="button" data-rail-prev aria-label="Previous" class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center hover:bg-brandDark transition disabled:opacity-30 disabled:cursor-default"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></button>
      <button type="button" data-rail-next aria-label="Next" class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center hover:bg-brandDark transition disabled:opacity-30 disabled:cursor-default"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></button>
    </div>
    </div>
  </div>
  <div data-rail-track class="flex gap-3 sm:gap-6 overflow-x-auto no-scrollbar snap-x snap-mandatory scroll-smooth -mx-4 px-4 scroll-pl-4 sm:mx-0 sm:px-0 sm:scroll-pl-0 pb-1">
    <?php foreach ($items as $rp): ?>
      <div class="w-[46%] sm:w-[31%] lg:w-[calc((100%-4.5rem)/4)] flex-shrink-0 snap-start"><?php view('partials/product_card', ['p' => $rp]); ?></div>
    <?php endforeach; ?>
  </div>
</section>
