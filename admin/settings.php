<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$S = settings_all();
$errors = [];
$text = [
    'store_name' => 80, 'store_tagline' => 80, 'announcement' => 200, 'contact_phone' => 30, 'whatsapp' => 20, 'whatsapp_message' => 300, 'store_email' => 150,
    'store_address' => 200, 'support_hours' => 100, 'hero_badge' => 80, 'hero_heading' => 120, 'hero_text' => 400,
    'promo_label' => 60, 'promo_heading' => 120, 'promo_text' => 400, 'promo_button' => 40, 'promo_link' => 300,
    'facebook_url' => 300, 'instagram_url' => 300, 'tiktok_url' => 300, 'bkash_number' => 20, 'nagad_number' => 20,
    'meta_pixel_id' => 30, 'ga4_id' => 30, 'meta_title' => 160, 'meta_description' => 300,
    'topbar_1_text' => 120, 'topbar_1_link' => 300, 'topbar_2_text' => 120, 'topbar_2_link' => 300, 'topbar_3_text' => 120, 'topbar_3_link' => 300,
    'offer_title' => 60, 'offer_subtitle' => 120, 'offer_notice' => 300, 'offer_cart_need' => 200, 'offer_cart_button' => 80, 'offer_unlocked' => 200,
    'policy_shipping' => 5000, 'policy_returns' => 5000, 'policy_privacy' => 5000, 'policy_terms' => 5000,
];

if (is_post()) {
    $new = [];
    foreach ($text as $k => $max) {
        $new[$k] = trim(mb_substr(str_replace("\r\n", "\n", (string)($_POST[$k] ?? '')), 0, $max));
    }
    foreach (['fee_inside', 'fee_outside', 'free_delivery_min'] as $k) {
        $v = trim((string)($_POST[$k] ?? '0'));
        if (!ctype_digit($v) || (int)$v > 100000) {
            $errors[] = 'Delivery amounts must be whole numbers (0 or more).';
            break;
        }
        $new[$k] = (string)(int)$v;
    }
    $new['promo_enabled'] = !empty($_POST['promo_enabled']) ? '1' : '0';
    $new['offer_rule_enabled'] = !empty($_POST['offer_rule_enabled']) ? '1' : '0';
    foreach (['offer_min_amount' => 'Minimum order amount', 'offer_max_per_item' => 'Max of each offer item'] as $k => $l) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($v !== '' && (!ctype_digit($v) || (int)$v > 1000000)) {
            $errors[] = $l . ' must be a whole number (or empty).';
        }
        $new[$k] = $v === '' ? '' : (string)(int)$v;
    }
    $new['offer_max_per_item'] = $new['offer_max_per_item'] === '' ? '0' : $new['offer_max_per_item'];
    for ($i = 1; $i <= 3; $i++) {
        $lk = $new['topbar_' . $i . '_link'];
        if ($lk !== '' && safe_link($lk) === '') {
            $errors[] = 'Top bar link ' . $i . ' must be a page like “/offers” or “/category/bags”, or a full https:// address.';
        }
    }
    if ($new['store_name'] === '') {
        $errors[] = 'Store name is required.';
    }
    if ($new['store_email'] !== '' && !filter_var($new['store_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Store email is not valid.';
    }
    foreach (['facebook_url', 'instagram_url', 'tiktok_url'] as $k) {
        if ($new[$k] !== '' && !preg_match('#^https://[^\s<>"]+$#i', $new[$k])) {
            $errors[] = 'Social links must start with https:// (' . $k . ').';
        }
    }
    if ($new['promo_link'] !== '' && !preg_match('#^(https://[^\s<>"]+|[a-z0-9/_\-?=&.]+)$#i', $new['promo_link'])) {
        $errors[] = 'Banner link must be a page like “shop” or “category/watches”, or a full https:// address.';
    }
    if ($new['whatsapp'] !== '' && !preg_match('/^(\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s\-]/', '', $new['whatsapp']))) {
        $errors[] = 'WhatsApp number must be a Bangladesh mobile number, e.g. 01712345678.';
    }
    foreach (['bkash_number' => 'bKash', 'nagad_number' => 'Nagad'] as $k => $l) {
        if ($new[$k] !== '' && !preg_match('/^01[3-9]\d{8}$/', preg_replace('/[\s\-]/', '', $new[$k]))) {
            $errors[] = $l . ' number must be an 11-digit mobile number, or leave it empty to turn ' . $l . ' off.';
        }
    }
    if ($new['meta_pixel_id'] !== '' && !preg_match('/^\d{10,20}$/', $new['meta_pixel_id'])) {
        $errors[] = 'Meta Pixel ID should be 10–20 digits.';
    }
    if ($new['ga4_id'] !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', strtoupper($new['ga4_id']))) {
        $errors[] = 'Google Analytics ID should look like G-XXXXXXXXXX.';
    }
    $new['ga4_id'] = strtoupper($new['ga4_id']);

    // Image uploads (logo, hero, promo)
    $replaced = [];
    if (!$errors) {
        foreach (['logo' => 800, 'hero_image' => 1800, 'promo_image' => 1600] as $k => $w) {
            $files = upload_files_list($_FILES[$k] ?? null);
            if ($files) {
                $r = upload_image($files[0], 'site', $w);
                if ($r['ok']) {
                    $replaced[] = $S[$k];
                    $new[$k] = $r['path'];
                } else {
                    $errors[] = ucfirst(str_replace('_', ' ', $k)) . ': ' . $r['error'];
                }
            } elseif (!empty($_POST['remove_' . $k])) {
                $replaced[] = $S[$k];
                $new[$k] = $k === 'logo' ? '' : setting_defaults()[$k];
            }
        }
    }
    if ($errors) {
        foreach (['logo', 'hero_image', 'promo_image'] as $k) {
            if (isset($new[$k]) && $new[$k] !== $S[$k]) {
                upload_delete($new[$k]);
            }
        }
        $S = array_merge($S, array_diff_key($new, array_flip(['logo', 'hero_image', 'promo_image'])));
    } else {
        setting_save($new);
        foreach ($replaced as $old) {
            upload_delete($old ?: null);
        }
        flash('success', 'Settings saved — the store is updated.');
        redirect('admin/settings.php');
    }
}

$ic = a_input_class();
$field = function (string $key, string $label, string $help = '', string $type = 'text') use ($S, $ic) {
    echo '<label class="block text-xs uppercase tracking-wider font-medium">' . e($label);
    if ($type === 'textarea') {
        echo '<textarea name="' . e($key) . '" rows="3" class="mt-1 normal-case tracking-normal ' . $ic . '">' . e($S[$key]) . '</textarea>';
    } else {
        echo '<input type="' . e($type) . '" name="' . e($key) . '" value="' . e($S[$key]) . '" class="mt-1 normal-case tracking-normal ' . $ic . '">';
    }
    if ($help) {
        echo '<span class="block text-[11px] text-taupe normal-case tracking-normal font-normal mt-1">' . e($help) . '</span>';
    }
    echo '</label>';
};
$imageField = function (string $key, string $label) use ($S) {
    echo '<div><span class="block text-xs uppercase tracking-wider font-medium mb-1">' . e($label) . '</span>';
    if ($S[$key]) {
        echo '<img src="' . e(img_url($S[$key], 'sm')) . '" alt="" class="h-24 rounded-lg border border-taupe/20 mb-2 object-cover bg-beige">';
        echo '<label class="flex items-center gap-2 text-xs mb-2"><input type="checkbox" name="remove_' . e($key) . '" value="1"> ' . ($key === 'logo' ? 'Remove logo (show text name)' : 'Reset to default image') . '</label>';
    }
    echo '<input type="file" name="' . e($key) . '" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-charcoal file:text-ivory"></div>';
};
$section = fn(string $t, string $d = '') => '<div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-4"><div><h2 class="font-editorial text-lg">' . e($t) . '</h2>' . ($d ? '<p class="text-xs text-taupe">' . e($d) . '</p>' : '') . '</div>';
admin_header('Store Settings', 'settings');
?>
<?php if ($errors): ?>
  <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900 space-y-1" role="alert"><?php foreach ($errors as $err): ?><p>• <?= e($err) ?></p><?php endforeach; ?></div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="space-y-6 max-w-4xl" data-loading-form data-unsaved-warning>
  <?= csrf_field() ?>

  <?= $section('Store & contact', 'Shown in the header, footer and on WhatsApp links.') ?>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php $field('store_name', 'Store name *'); $field('store_tagline', 'Small line under the name'); ?>
      <?php $field('whatsapp', 'WhatsApp number', 'e.g. 01712345678 — powers the floating WhatsApp button'); $field('contact_phone', 'Contact phone'); ?>
      <div class="sm:col-span-2"><?php $field('whatsapp_message', 'WhatsApp greeting message', 'Pre-filled when a customer taps the WhatsApp button'); ?></div>
      <?php $field('store_email', 'Store email', '', 'email'); $field('support_hours', 'Support hours'); ?>
      <div class="sm:col-span-2"><?php $field('store_address', 'Address'); ?></div>
      <?php $imageField('logo', 'Logo (optional — the China Style logo is already built in; upload only to replace it)'); ?>
    </div>
  </div>

  <?= $section('Orange top bar', 'Up to 3 messages that take turns every 4 seconds. Add a link to make a message clickable. Leave a message empty to hide it.') ?>
    <datalist id="link-suggestions">
      <option value="/offers">Hot Deals page</option>
      <option value="/shop">All products</option>
      <option value="/new-arrivals">New arrivals</option>
      <option value="/best-sellers">Best sellers</option>
      <?php foreach (catalog_categories() as $lc): ?><option value="/category/<?= e($lc['slug']) ?>"><?= e($lc['name']) ?></option><?php endforeach; ?>
    </datalist>
    <div class="space-y-3">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <div class="grid sm:grid-cols-[1fr_220px] gap-3">
        <label class="block text-xs uppercase tracking-wider font-medium">Message <?= $i ?>
          <input type="text" name="topbar_<?= $i ?>_text" value="<?= e($S['topbar_' . $i . '_text']) ?>" maxlength="120" placeholder="<?= $i === 1 ? 'ডিসকাউন্ট প্রোডাক্ট দেখতে ক্লিক করুন →' : '' ?>" class="mt-1 normal-case tracking-normal <?= $ic ?>">
        </label>
        <label class="block text-xs uppercase tracking-wider font-medium">Link (optional)
          <input type="text" name="topbar_<?= $i ?>_link" value="<?= e($S['topbar_' . $i . '_link']) ?>" list="link-suggestions" maxlength="300" placeholder="/offers" class="mt-1 normal-case tracking-normal <?= $ic ?>">
        </label>
      </div>
      <?php endfor; ?>
      <p class="text-[11px] text-taupe">Links: <code>/offers</code> = Hot Deals page, <code>/category/bags</code> = a category, or paste a product page / any https:// address.</p>
    </div>
  </div>

  <?= $section('Hot Deals & offer rules', 'Tick “Offer product (Hot Deals)” on a product to put it here. When the minimum is set, a bag with an offer product needs at least that product total (delivery not counted). Regular products count toward it.') ?>
    <div class="grid sm:grid-cols-3 gap-4">
      <label class="flex items-center gap-2 text-sm font-medium sm:col-span-3"><input type="checkbox" name="offer_rule_enabled" value="1" <?= $S['offer_rule_enabled'] === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-charcoal"> Minimum order rule is ON</label>
      <?php $field('offer_min_amount', 'Minimum order for offer products (৳)', 'e.g. 500 or 1000 — empty or 0 = no minimum', 'number'); ?>
      <?php $field('offer_max_per_item', 'Max of each offer item per order', '0 = no limit', 'number'); ?>
      <div></div>
      <?php $field('offer_title', 'Offer page title', 'e.g. Hot Deals'); ?>
      <div class="sm:col-span-2"><?php $field('offer_subtitle', 'Offer page subtitle', 'e.g. Up to 40% off · Cash on Delivery'); ?></div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-taupe/15">
      <p class="sm:col-span-2 text-[11px] text-taupe">Write <code>{min}</code> where the minimum amount should appear and <code>{need}</code> for the amount still missing. They fill in automatically (Bangla digits in Bangla messages). Leave a box empty to use the default.</p>
      <div class="sm:col-span-2"><?php $field('offer_notice', 'Notice on offer page & offer products'); ?></div>
      <?php $field('offer_cart_need', 'Bag message when minimum not reached'); $field('offer_cart_button', 'Bag button when minimum not reached'); ?>
      <div class="sm:col-span-2"><?php $field('offer_unlocked', 'Message when the minimum is reached'); ?></div>
    </div>
  </div>

  <?= $section('Delivery charges', 'At checkout the customer chooses Inside Dhaka or Outside Dhaka.') ?>
    <div class="grid sm:grid-cols-3 gap-4">
      <?php $field('fee_inside', 'Inside Dhaka (৳)', '', 'number'); $field('fee_outside', 'Outside Dhaka (৳)', '', 'number'); $field('free_delivery_min', 'Free delivery from (৳)', '0 = never free', 'number'); ?>
    </div>
  </div>

  <?= $section('Payment methods', 'Cash on Delivery is always on. Fill in a number to also accept manual bKash / Nagad Send Money. Leave empty to hide that option.') ?>
    <div class="grid sm:grid-cols-2 gap-4"><?php $field('bkash_number', 'bKash number'); $field('nagad_number', 'Nagad number'); ?></div>
  </div>

  <?= $section('Homepage hero') ?>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php $field('hero_badge', 'Small badge text'); $field('hero_heading', 'Heading'); ?>
      <div class="sm:col-span-2"><?php $field('hero_text', 'Description', '', 'textarea'); ?></div>
      <?php $imageField('hero_image', 'Hero photo'); ?>
    </div>
  </div>

  <?= $section('Homepage promotional banner') ?>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="promo_enabled" value="1" <?= $S['promo_enabled'] === '1' ? 'checked' : '' ?> class="accent-charcoal"> Show the banner</label>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php $field('promo_label', 'Small label'); $field('promo_heading', 'Heading', 'Press Enter for a new line', 'textarea'); ?>
      <div class="sm:col-span-2"><?php $field('promo_text', 'Text', '', 'textarea'); ?></div>
      <?php $field('promo_button', 'Button text'); $field('promo_link', 'Button link', 'e.g. shop, new-arrivals, category/watches'); ?>
      <?php $imageField('promo_image', 'Banner photo'); ?>
    </div>
  </div>

  <?= $section('Social media') ?>
    <div class="grid sm:grid-cols-3 gap-4"><?php $field('facebook_url', 'Facebook page URL', '', 'url'); $field('instagram_url', 'Instagram URL', '', 'url'); $field('tiktok_url', 'TikTok URL', '', 'url'); ?></div>
  </div>

  <?= $section('Search engines & ads tracking', 'Pixel and Analytics only load when you enter an ID.') ?>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php $field('meta_title', 'Homepage title'); $field('meta_pixel_id', 'Meta (Facebook) Pixel ID'); ?>
      <?php $field('meta_description', 'Homepage description', '', 'textarea'); $field('ga4_id', 'Google Analytics 4 ID', 'G-XXXXXXXXXX'); ?>
    </div>
  </div>

  <?= $section('Policies', 'Shown on the policy pages linked in the footer. Each line becomes a paragraph.') ?>
    <?php $field('policy_shipping', 'Shipping & delivery policy', '', 'textarea'); $field('policy_returns', 'Return & exchange policy', '', 'textarea'); ?>
    <?php $field('policy_privacy', 'Privacy policy', '', 'textarea'); $field('policy_terms', 'Terms & conditions', '', 'textarea'); ?>
  </div>

  <div class="sticky bottom-0 bg-ivory/95 backdrop-blur py-3 border-t border-taupe/25 flex justify-end">
    <button class="<?= a_btn() ?>">Save &amp; Publish Settings</button>
  </div>
</form>
<?php admin_footer(); ?>
