<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$product = $id ? product_by_id($id) : null;
if ($id && !$product) {
    flash('error', 'Product not found.');
    redirect('admin/products.php');
}
$cats = catalog_categories(false);
if (!$cats) {
    flash('error', 'Create a category first.');
    redirect('admin/categories.php');
}
$errors = [];
$p = $product ?: [
    'id' => 0, 'name' => '', 'slug' => '', 'sku' => '', 'category_id' => $cats[0]['id'], 'description' => '', 'details' => '',
    'regular_price' => '', 'sale_price' => '', 'stock' => 10, 'stock_status' => 'in_stock', 'variant_label' => 'Color',
    'main_image' => null, 'is_published' => 1, 'is_featured' => 0, 'is_bestseller' => 0, 'is_offer' => 0, 'is_new_arrival' => 1, 'is_sample' => 0,
    'meta_title' => '', 'meta_description' => '', 'sort_order' => 0,
];
$variants = $id ? product_variants($id, false) : [];
$gallery = $id ? product_images($id) : [];
$recommended = $id ? product_recommendation_ids($id) : [];

/** Files posted as variant_images[rowKey][] for one option row. */
function variant_row_files(string $key): array
{
    $f = $_FILES['variant_images'] ?? null;
    if (!$f || !isset($f['name'][$key]) || !is_array($f['name'][$key])) {
        return [];
    }
    $one = [];
    foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $k) {
        $one[$k] = $f[$k][$key];
    }
    return upload_files_list($one);
}

if (is_post()) {
    $in = [
        'name' => trim(mb_substr((string)($_POST['name'] ?? ''), 0, 160)),
        'slug' => slugify((string)($_POST['slug'] ?? '') ?: (string)($_POST['name'] ?? '')),
        'sku' => strtoupper(trim(mb_substr((string)($_POST['sku'] ?? ''), 0, 40))),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'description' => trim((string)($_POST['description'] ?? '')),
        'details' => trim((string)($_POST['details'] ?? '')),
        'regular_price' => (string)($_POST['regular_price'] ?? ''),
        'sale_price' => trim((string)($_POST['sale_price'] ?? '')),
        'stock' => (string)($_POST['stock'] ?? '0'),
        'stock_status' => ($_POST['stock_status'] ?? '') === 'out_of_stock' ? 'out_of_stock' : 'in_stock',
        'variant_label' => trim(mb_substr((string)($_POST['variant_label'] ?? 'Color'), 0, 40)) ?: 'Option',
        'is_published' => !empty($_POST['is_published']) ? 1 : 0,
        'is_featured' => !empty($_POST['is_featured']) ? 1 : 0,
        'is_bestseller' => !empty($_POST['is_bestseller']) ? 1 : 0,
        'is_offer' => !empty($_POST['is_offer']) ? 1 : 0,
        'is_new_arrival' => !empty($_POST['is_new_arrival']) ? 1 : 0,
        'meta_title' => trim(mb_substr((string)($_POST['meta_title'] ?? ''), 0, 160)),
        'meta_description' => trim(mb_substr((string)($_POST['meta_description'] ?? ''), 0, 300)),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
    ];
    if (mb_strlen($in['name']) < 2) {
        $errors[] = 'Product name is required.';
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-_.]{1,39}$/', $in['sku'])) {
        $errors[] = 'SKU is required (letters, numbers and dashes only), e.g. CS-SG-009.';
    } elseif (db_val('SELECT id FROM products WHERE sku = ? AND id <> ?', [$in['sku'], $id])) {
        $errors[] = 'Another product already uses SKU ' . $in['sku'] . '.';
    }
    if (!db_val('SELECT id FROM categories WHERE id = ?', [$in['category_id']])) {
        $errors[] = 'Please choose a category.';
    }
    if (!ctype_digit($in['regular_price']) || (int)$in['regular_price'] <= 0 || (int)$in['regular_price'] > 10000000) {
        $errors[] = 'Regular price must be a whole number of taka above 0.';
    }
    if ($in['sale_price'] !== '') {
        if (!ctype_digit($in['sale_price']) || (int)$in['sale_price'] <= 0) {
            $errors[] = 'Sale price must be a whole number, or leave it empty.';
        } elseif ((int)$in['sale_price'] >= (int)$in['regular_price']) {
            $errors[] = 'Sale price must be lower than the regular price (or leave it empty).';
        }
    }
    if (!preg_match('/^-?\d+$/', $in['stock']) || (int)$in['stock'] < 0 || (int)$in['stock'] > 1000000) {
        $errors[] = 'Stock quantity must be 0 or more.';
    }
    if ($in['slug'] !== '' && db_val('SELECT id FROM products WHERE slug = ? AND id <> ?', [$in['slug'], $id])) {
        $in['slug'] = unique_product_slug($in['slug'], $id);
    }

    // Variants
    $vIn = [];
    foreach ((array)($_POST['variants'] ?? []) as $rowKey => $row) {
        if (!is_array($row)) {
            continue;
        }
        $vSku = strtoupper(trim(mb_substr((string)($row['sku'] ?? ''), 0, 40)));
        if ($vSku !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\-_.]{0,39}$/', $vSku)) {
            $errors[] = 'Option SKU “' . $vSku . '” can only use letters, numbers and dashes.';
        }
        $name = trim(mb_substr((string)($row['name'] ?? ''), 0, 80));
        $vid = (int)($row['id'] ?? 0);
        $del = !empty($row['delete']);
        if ($name === '' && !$vid) {
            continue;
        }
        $stockStr = trim((string)($row['stock'] ?? ''));
        if ($stockStr !== '' && (!preg_match('/^\d+$/', $stockStr))) {
            $errors[] = 'Option stock for “' . $name . '” must be a number or empty.';
        }
        $adj = trim((string)($row['price_adjust'] ?? '0'));
        if ($adj !== '' && !preg_match('/^-?\d+$/', $adj)) {
            $errors[] = 'Price difference for “' . $name . '” must be a whole number (e.g. 100 or -50).';
        }
        if ($name === '' && !$del) {
            $errors[] = 'Every option needs a name.';
        }
        $vIn[] = ['key' => (string)$rowKey, 'sku' => $vSku, 'id' => $vid, 'name' => $name, 'price_adjust' => (int)$adj, 'stock' => $stockStr === '' ? null : (int)$stockStr, 'is_active' => !empty($row['active']) ? 1 : 0, 'delete' => $del];
    }

    // Recommended products ("You May Also Like"), in the order ticked, max 12
    $recIn = [];
    foreach ((array)($_POST['recommended'] ?? []) as $rid) {
        $rid = (int)$rid;
        if ($rid > 0 && $rid !== $id && !in_array($rid, $recIn, true)) {
            $recIn[] = $rid;
        }
    }
    if (count($recIn) > 12) {
        $errors[] = 'Choose at most 12 recommended products (you ticked ' . count($recIn) . ').';
    }

    // Images
    $newMain = null;
    $mainFiles = upload_files_list($_FILES['main_image'] ?? null);
    $galleryFiles = upload_files_list($_FILES['gallery'] ?? null);
    if (count($galleryFiles) > 12) {
        $errors[] = 'Please upload at most 12 gallery images at a time.';
    }
    $variantFileCount = 0;
    foreach ($vIn as $v) {
        $variantFileCount += count(variant_row_files($v['key']));
    }
    if (count($mainFiles) + count($galleryFiles) + $variantFileCount > 20) {
        $errors[] = 'Please upload at most 20 photos per save (main + gallery + option photos). Save, then add the rest.';
    }
    $uploaded = [];
    $variantUploads = [];   // rowKey => [paths]
    if (!$errors) {
        if ($mainFiles) {
            $r = upload_image($mainFiles[0], 'products');
            if ($r['ok']) {
                $newMain = $r['path'];
                $uploaded[] = $r['path'];
            } else {
                $errors[] = 'Main image: ' . $r['error'];
            }
        }
        foreach ($galleryFiles as $gf) {
            $r = upload_image($gf, 'products');
            if ($r['ok']) {
                $uploaded[] = $r['path'];
            } else {
                $errors[] = 'Gallery image “' . mb_substr((string)$gf['name'], 0, 60) . '”: ' . $r['error'];
            }
        }
        foreach ($vIn as $v) {
            if ($v['delete']) {
                continue;
            }
            foreach (variant_row_files($v['key']) as $vf) {
                $r = upload_image($vf, 'products');
                if ($r['ok']) {
                    $variantUploads[$v['key']][] = $r['path'];
                } else {
                    $errors[] = 'Photo for option “' . $v['name'] . '”: ' . $r['error'];
                }
            }
        }
    }
    $willHaveMain = $newMain || ($product && $product['main_image'] && empty($_POST['remove_main']));
    if (!$errors && $in['is_published'] && !$willHaveMain) {
        $errors[] = 'Upload a main image before publishing (or untick “Published” to save as a draft).';
    }

    if ($errors) {
        foreach (array_merge($uploaded, ...array_values($variantUploads)) as $u) {
            upload_delete($u);
        }
        $p = array_merge($p, $in);
        $recommended = $recIn;
        $variants = array_map(fn($v) => $v + ['sort_order' => 0], $vIn);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $oldMain = $product['main_image'] ?? null;
            $main = $oldMain;
            if ($newMain) {
                $main = $newMain;
            } elseif (!empty($_POST['remove_main'])) {
                $main = null;
            }
            $fields = [
                $in['category_id'], $in['name'], $in['slug'] ?: unique_product_slug($in['name'], $id), $in['sku'], $in['description'], $in['details'],
                (int)$in['regular_price'], $in['sale_price'] === '' ? null : (int)$in['sale_price'], (int)$in['stock'], $in['stock_status'],
                $in['variant_label'], $main, $in['is_published'], $in['is_featured'], $in['is_bestseller'], $in['is_new_arrival'], $in['is_offer'],
                $in['meta_title'] ?: null, $in['meta_description'] ?: null, $in['sort_order'],
            ];
            if ($id) {
                db_exec('UPDATE products SET category_id=?, name=?, slug=?, sku=?, description=?, details=?, regular_price=?, sale_price=?, stock=?, stock_status=?,
                    variant_label=?, main_image=?, is_published=?, is_featured=?, is_bestseller=?, is_new_arrival=?, is_offer=?, meta_title=?, meta_description=?, sort_order=?, is_sample=0
                    WHERE id=?', array_merge($fields, [$id]));
            } else {
                db_exec('INSERT INTO products (category_id, name, slug, sku, description, details, regular_price, sale_price, stock, stock_status,
                    variant_label, main_image, is_published, is_featured, is_bestseller, is_new_arrival, is_offer, meta_title, meta_description, sort_order)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $fields);
                $id = (int)$pdo->lastInsertId();
            }

            // Gallery: remove ticked, reorder, add new
            $toDelete = [];
            foreach ((array)($_POST['gallery_delete'] ?? []) as $gid) {
                $row = db_one('SELECT path FROM product_images WHERE id = ? AND product_id = ?', [(int)$gid, $id]);
                if ($row) {
                    db_exec('DELETE FROM product_images WHERE id = ?', [(int)$gid]);
                    $toDelete[] = $row['path'];
                }
            }
            foreach ((array)($_POST['gallery_order'] ?? []) as $gid => $ord) {
                db_exec('UPDATE product_images SET sort_order = ? WHERE id = ? AND product_id = ?', [(int)$ord, (int)$gid, $id]);
            }
            $maxSort = (int)db_val('SELECT COALESCE(MAX(sort_order), 0) FROM product_images WHERE product_id = ?', [$id]);
            foreach ($uploaded as $path) {
                if ($path === $newMain) {
                    continue;
                }
                db_exec('INSERT INTO product_images (product_id, path, alt, sort_order) VALUES (?, ?, ?, ?)', [$id, $path, $in['name'], ++$maxSort]);
            }

            // Variants
            $sort = 0;
            $variantIdByKey = [];
            foreach ($vIn as $v) {
                if ($v['id']) {
                    if ($v['delete']) {
                        db_exec('DELETE FROM product_variants WHERE id = ? AND product_id = ?', [$v['id'], $id]);
                    } else {
                        db_exec('UPDATE product_variants SET name=?, sku=?, price_adjust=?, stock=?, is_active=?, sort_order=? WHERE id=? AND product_id=?',
                            [$v['name'], $v['sku'] ?: null, $v['price_adjust'], $v['stock'], $v['is_active'], $sort++, $v['id'], $id]);
                        $variantIdByKey[$v['key']] = $v['id'];
                    }
                } elseif (!$v['delete'] && $v['name'] !== '') {
                    db_exec('INSERT INTO product_variants (product_id, name, sku, price_adjust, stock, is_active, sort_order) VALUES (?,?,?,?,?,?,?)',
                        [$id, $v['name'], $v['sku'] ?: null, $v['price_adjust'], $v['stock'], $v['is_active'], $sort++]);
                    $variantIdByKey[$v['key']] = (int)$pdo->lastInsertId();
                }
            }

            // Which colour/option each existing gallery photo belongs to ("" = all options)
            $validVariantIds = array_map('intval', array_column(db_all('SELECT id FROM product_variants WHERE product_id = ?', [$id]), 'id'));
            foreach ((array)($_POST['gallery_variant'] ?? []) as $gid => $vid) {
                $vid = (int)$vid;
                db_exec('UPDATE product_images SET variant_id = ? WHERE id = ? AND product_id = ?',
                    [in_array($vid, $validVariantIds, true) ? $vid : null, (int)$gid, $id]);
            }
            // New photos uploaded inside an option row are linked to that option
            foreach ($variantUploads as $key => $paths) {
                $vid = $variantIdByKey[$key] ?? null;
                foreach ($paths as $path) {
                    db_exec('INSERT INTO product_images (product_id, variant_id, path, alt, sort_order) VALUES (?, ?, ?, ?, ?)', [$id, $vid, $path, $in['name'], ++$maxSort]);
                }
            }

            // Recommended products
            db_exec('DELETE FROM product_recommendations WHERE product_id = ?', [$id]);
            foreach ($recIn as $i => $rid) {
                db_exec('INSERT IGNORE INTO product_recommendations (product_id, recommended_id, sort_order)
                    SELECT ?, id, ? FROM products WHERE id = ?', [$id, $i, $rid]);
            }
            $pdo->commit();
            if ($oldMain && $oldMain !== $main) {
                upload_delete($oldMain);
            }
            foreach ($toDelete as $d) {
                upload_delete($d);
            }
            flash('success', 'Product saved.' . ($in['is_published'] ? ' It is live on the store.' : ' It is saved as a hidden draft.'));
            $slug = db_val('SELECT slug FROM products WHERE id = ?', [$id]);
            if (($_POST['after'] ?? '') === 'preview') {
                redirect(url('product/' . $slug));
            }
            redirect('admin/product-edit.php?id=' . $id);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            foreach (array_merge($uploaded, ...array_values($variantUploads)) as $u) {
                upload_delete($u);
            }
            error_log('product save failed: ' . $ex->getMessage());
            $errors[] = 'Could not save the product. ' . (config('debug') ? $ex->getMessage() : 'Please try again.');
            $p = array_merge($p, $in);
            $recommended = $recIn;
        }
    }
}
$photoCount = [];
foreach ($gallery as $g) {
    if (!empty($g['variant_id'])) {
        $photoCount[(int)$g['variant_id']] = ($photoCount[(int)$g['variant_id']] ?? 0) + 1;
    }
}
$savedVariants = array_values(array_filter($variants, fn($v) => !empty($v['id']) && empty($v['delete'])));
$allProducts = db_all('SELECT p.id, p.name, p.sku, p.main_image, p.is_published, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
    WHERE p.id <> ? ORDER BY p.is_published DESC, c.sort_order, p.name', [$id]);

$suggestSku = '';
if (!$id && $p['sku'] === '') {
    $n = (int)db_val('SELECT COUNT(*) FROM products') + 1;
    do {
        $suggestSku = 'CS-' . str_pad((string)$n++, 4, '0', STR_PAD_LEFT);
    } while (db_val('SELECT id FROM products WHERE sku = ?', [$suggestSku]));
}
$ic = a_input_class();
$lbl = 'block text-xs uppercase tracking-wider font-medium mb-1';
admin_header($id ? 'Edit Product' : 'Add Product', 'products');
?>
<a href="products.php" class="text-xs uppercase tracking-wider text-taupe hover:text-charcoal">← All products</a>
<?php if ($errors): ?>
  <div class="mt-3 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-900 space-y-1" role="alert">
    <?php foreach ($errors as $err): ?><p>• <?= e($err) ?></p><?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if ((int)($p['is_sample'] ?? 0)): ?>
  <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-300 text-sm text-amber-900">This is a <strong>sample product</strong> from the installer. Saving it with your own details turns it into a normal product.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-12 gap-6 mt-4" data-loading-form data-unsaved-warning>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="xl:col-span-8 space-y-6">
    <div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-4">
      <h2 class="font-editorial text-lg">Basic information</h2>
      <div><label class="<?= $lbl ?>" for="f-name">Product name *</label><input id="f-name" name="name" required maxlength="160" value="<?= e($p['name']) ?>" class="<?= $ic ?>" data-slug-source></div>
      <div class="grid sm:grid-cols-3 gap-4">
        <div><label class="<?= $lbl ?>" for="f-cat">Category *</label>
          <select id="f-cat" name="category_id" class="<?= $ic ?>">
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$p['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select></div>
        <div><label class="<?= $lbl ?>" for="f-sku">SKU (product code) *</label><input id="f-sku" name="sku" required maxlength="40" value="<?= e($p['sku'] ?: $suggestSku) ?>" class="<?= $ic ?> uppercase"></div>
        <div><label class="<?= $lbl ?>" for="f-slug">Web address</label><input id="f-slug" name="slug" maxlength="180" value="<?= e($p['slug']) ?>" placeholder="auto from name" class="<?= $ic ?>" data-slug-target></div>
      </div>
      <div><label class="<?= $lbl ?>" for="f-desc">Description</label><textarea id="f-desc" name="description" rows="4" class="<?= $ic ?>" placeholder="What makes this piece special? Who is it for?"><?= e($p['description']) ?></textarea></div>
      <div><label class="<?= $lbl ?>" for="f-details">Product details &amp; care</label><textarea id="f-details" name="details" rows="3" class="<?= $ic ?>" placeholder="Material, size, what's in the box, care tips…"><?= e($p['details']) ?></textarea></div>
    </div>

    <div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-4">
      <h2 class="font-editorial text-lg">Price &amp; stock</h2>
      <div class="grid sm:grid-cols-4 gap-4">
        <div><label class="<?= $lbl ?>" for="f-reg">Regular price (৳) *</label><input id="f-reg" name="regular_price" required inputmode="numeric" pattern="\d+" value="<?= e($p['regular_price']) ?>" class="<?= $ic ?>"></div>
        <div><label class="<?= $lbl ?>" for="f-sale">Sale price (৳)</label><input id="f-sale" name="sale_price" inputmode="numeric" pattern="\d*" value="<?= e((string)($p['sale_price'] ?? '')) ?>" placeholder="optional" class="<?= $ic ?>"></div>
        <div><label class="<?= $lbl ?>" for="f-stock">Stock quantity *</label><input id="f-stock" name="stock" required inputmode="numeric" value="<?= e((string)$p['stock']) ?>" class="<?= $ic ?>"></div>
        <div><label class="<?= $lbl ?>" for="f-ss">Stock status</label>
          <select id="f-ss" name="stock_status" class="<?= $ic ?>">
            <option value="in_stock" <?= $p['stock_status'] === 'in_stock' ? 'selected' : '' ?>>In stock</option>
            <option value="out_of_stock" <?= $p['stock_status'] === 'out_of_stock' ? 'selected' : '' ?>>Out of stock</option>
          </select></div>
      </div>
      <p class="text-xs text-taupe">Leave sale price empty for no discount. Stock goes down automatically with every order and comes back when an order is cancelled or returned.</p>
    </div>

    <div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-4">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 class="font-editorial text-lg">Options (colors, sizes…)</h2>
          <p class="text-xs text-taupe">Customers must choose one option. Leave empty if the product has no options. For color + size combinations, add one option per combination, e.g. “Black / M”.</p>
        </div>
        <div class="w-44"><label class="<?= $lbl ?>" for="f-vl">Option title</label><input id="f-vl" name="variant_label" maxlength="40" value="<?= e($p['variant_label']) ?>" placeholder="Color, Size, Finish" class="<?= $ic ?>"></div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-sm">
          <thead><tr class="text-[11px] uppercase tracking-wider text-taupe text-left"><th class="pb-2 pr-2 min-w-[130px]">Name</th><th class="pb-2 pr-2 w-40">Option SKU</th><th class="pb-2 pr-2 w-24">Price diff ৳</th><th class="pb-2 pr-2 w-24">Own stock</th><th class="pb-2 pr-2 min-w-[170px]">Photos of this option</th><th class="pb-2 pr-2 w-14">Active</th><th class="pb-2 w-14">Delete</th></tr></thead>
          <tbody data-variant-rows>
          <?php foreach ($variants as $i => $v): ?>
            <tr>
              <td class="pr-2 pb-2"><input type="hidden" name="variants[<?= $i ?>][id]" value="<?= (int)$v['id'] ?>"><input name="variants[<?= $i ?>][name]" value="<?= e($v['name']) ?>" maxlength="80" class="<?= $ic ?>"></td>
              <td class="pr-2 pb-2"><input name="variants[<?= $i ?>][sku]" value="<?= e((string)($v['sku'] ?? '')) ?>" maxlength="40" placeholder="optional" class="<?= $ic ?> uppercase"></td>
              <td class="pr-2 pb-2"><input name="variants[<?= $i ?>][price_adjust]" value="<?= (int)$v['price_adjust'] ?>" class="<?= $ic ?>"></td>
              <td class="pr-2 pb-2"><input name="variants[<?= $i ?>][stock]" value="<?= $v['stock'] === null ? '' : (int)$v['stock'] ?>" placeholder="shared" class="<?= $ic ?>"></td>
              <td class="pr-2 pb-2">
                <input type="file" name="variant_images[<?= $i ?>][]" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] file:mr-2 file:px-2 file:py-1.5 file:rounded file:border-0 file:bg-charcoal file:text-ivory file:text-[11px]">
                <?php $pc = $photoCount[(int)($v['id'] ?? 0)] ?? 0; ?>
                <span class="block text-[11px] mt-0.5 <?= $pc ? 'text-emerald-700' : 'text-taupe' ?>"><?= $pc ? $pc . ' photo' . ($pc > 1 ? 's' : '') . ' linked' : 'No own photos yet' ?></span>
              </td>
              <td class="pr-2 pb-2 text-center"><input type="checkbox" name="variants[<?= $i ?>][active]" value="1" <?= (int)$v['is_active'] ? 'checked' : '' ?> class="accent-charcoal w-4 h-4"></td>
              <td class="pb-2 text-center"><input type="checkbox" name="variants[<?= $i ?>][delete]" value="1" <?= !empty($v['delete']) ? 'checked' : '' ?> class="accent-rose-600 w-4 h-4"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <template data-variant-template>
        <tr>
          <td class="pr-2 pb-2"><input type="hidden" name="variants[__i__][id]" value="0"><input name="variants[__i__][name]" maxlength="80" placeholder="e.g. Jet Black" class="<?= $ic ?>"></td>
          <td class="pr-2 pb-2"><input name="variants[__i__][sku]" maxlength="40" placeholder="optional" class="<?= $ic ?> uppercase"></td>
          <td class="pr-2 pb-2"><input name="variants[__i__][price_adjust]" value="0" class="<?= $ic ?>"></td>
          <td class="pr-2 pb-2"><input name="variants[__i__][stock]" placeholder="shared" class="<?= $ic ?>"></td>
          <td class="pr-2 pb-2"><input type="file" name="variant_images[__i__][]" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] file:mr-2 file:px-2 file:py-1.5 file:rounded file:border-0 file:bg-charcoal file:text-ivory file:text-[11px]"></td>
          <td class="pr-2 pb-2 text-center"><input type="checkbox" name="variants[__i__][active]" value="1" checked class="accent-charcoal w-4 h-4"></td>
          <td class="pb-2 text-center"><input type="checkbox" name="variants[__i__][delete]" value="1" class="accent-rose-600 w-4 h-4"></td>
        </tr>
      </template>
      <button type="button" data-add-variant class="<?= a_btn('secondary') ?>">+ Add option</button>
      <p class="text-xs text-taupe">“Price diff” adds to (or subtracts from) the product price for that option. “Own stock” is optional — leave empty to use the product stock. “Option SKU” is optional — leave empty to use the product SKU.</p>
      <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900"><strong>Colour photos:</strong> upload the real photos of each colour in its row (e.g. the black bag photos in the “Black” row). On the product page the first photo becomes the round colour swatch, and choosing that colour shows only its photos. You can also link existing gallery photos to a colour with the “Shows for” menu under each photo.</div>
    </div>

    <div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-3" data-rec-box>
      <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 class="font-editorial text-lg">“You May Also Like” products</h2>
          <p class="text-xs text-taupe">Optional. Tick up to 12 products to show first under this product. If you tick none, the store picks similar products automatically.</p>
        </div>
        <span class="text-xs font-semibold" data-rec-count><?= count($recommended) ?> / 12 selected</span>
      </div>
      <input type="search" data-rec-search placeholder="Search products by name or SKU…" class="<?= $ic ?>">
      <div class="max-h-72 overflow-y-auto border border-taupe/20 rounded-lg divide-y divide-taupe/10">
        <?php
        $recSorted = $allProducts;
        usort($recSorted, function ($a, $b) use ($recommended) {
            $ia = array_search((int)$a['id'], $recommended, true);
            $ib = array_search((int)$b['id'], $recommended, true);
            return ($ia === false ? 999 : $ia) <=> ($ib === false ? 999 : $ib);
        });
        foreach ($recSorted as $rp): $on = in_array((int)$rp['id'], $recommended, true); ?>
          <label class="flex items-center gap-3 px-3 py-2 cursor-pointer hover:bg-ivory" data-rec-item="<?= e(mb_strtolower($rp['name'] . ' ' . $rp['sku'])) ?>">
            <input type="checkbox" name="recommended[]" value="<?= (int)$rp['id'] ?>" <?= $on ? 'checked' : '' ?> class="accent-charcoal w-4 h-4 flex-shrink-0">
            <img src="<?= e(img_url($rp['main_image'], 'sm')) ?>" alt="" loading="lazy" class="w-9 h-9 rounded object-cover bg-beige flex-shrink-0">
            <span class="min-w-0 text-sm"><span class="block truncate font-medium"><?= e($rp['name']) ?></span><span class="block text-[11px] text-taupe"><?= e($rp['sku']) ?> • <?= e($rp['category_name']) ?><?= (int)$rp['is_published'] ? '' : ' • hidden' ?></span></span>
          </label>
        <?php endforeach; ?>
        <?php if (!$allProducts): ?><p class="p-3 text-xs text-taupe">Add more products to choose recommendations.</p><?php endif; ?>
      </div>
    </div>

    <div class="bg-softwhite p-5 sm:p-6 rounded-xl border border-taupe/25 space-y-4">
      <h2 class="font-editorial text-lg">Search engine (optional)</h2>
      <div><label class="<?= $lbl ?>" for="f-mt">SEO title</label><input id="f-mt" name="meta_title" maxlength="160" value="<?= e((string)$p['meta_title']) ?>" placeholder="Defaults to product name" class="<?= $ic ?>"></div>
      <div><label class="<?= $lbl ?>" for="f-md">SEO description</label><textarea id="f-md" name="meta_description" rows="2" maxlength="300" placeholder="Defaults to the start of the description" class="<?= $ic ?>"><?= e((string)$p['meta_description']) ?></textarea></div>
    </div>
  </div>

  <div class="xl:col-span-4 space-y-6">
    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
      <h2 class="font-editorial text-lg">Visibility</h2>
      <?php foreach (['is_published' => ['Published', 'Visible on the store. Untick to save as a hidden draft.'], 'is_featured' => ['Featured', 'Shown as the “Featured Look” on the homepage.'], 'is_new_arrival' => ['New arrival', 'Shown in New Arrivals.'], 'is_bestseller' => ['Best seller', 'Shown in Best Sellers.'], 'is_offer' => ['Offer product (Hot Deals)', 'Shown on the Hot Deals page with a DEAL badge. Follows the minimum order rule in Settings.']] as $k => [$l, $h]): ?>
        <label class="flex items-start gap-2.5 text-sm cursor-pointer">
          <input type="checkbox" name="<?= $k ?>" value="1" <?= (int)$p[$k] ? 'checked' : '' ?> class="mt-0.5 accent-charcoal w-4 h-4">
          <span><span class="font-semibold"><?= e($l) ?></span><span class="block text-xs text-taupe"><?= e($h) ?></span></span>
        </label>
      <?php endforeach; ?>
      <div><label class="<?= $lbl ?>" for="f-sort">Sort order</label><input id="f-sort" name="sort_order" type="number" value="<?= (int)$p['sort_order'] ?>" class="<?= $ic ?>"><p class="text-[11px] text-taupe mt-1">Lower numbers show first.</p></div>
      <div class="flex flex-col gap-2 pt-2">
        <button type="submit" name="after" value="stay" class="<?= a_btn() ?>">Save Product</button>
        <button type="submit" name="after" value="preview" class="<?= a_btn('secondary') ?>">Save &amp; Preview</button>
        <?php if ($id): ?><a href="<?= e(url('product/' . $p['slug'])) ?>" target="_blank" rel="noopener" class="text-xs text-center text-bronzeDark hover:underline">Open product page ↗</a><?php endif; ?>
      </div>
    </div>

    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
      <h2 class="font-editorial text-lg">Main image</h2>
      <div class="aspect-square rounded-lg overflow-hidden bg-beige border border-taupe/20">
        <img data-preview="main" src="<?= e(img_url($p['main_image'])) ?>" alt="" class="w-full h-full object-cover <?= $p['main_image'] ? '' : 'opacity-40' ?>">
      </div>
      <input type="file" name="main_image" accept="image/jpeg,image/png,image/webp" data-preview-input="main" class="block w-full text-xs file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-charcoal file:text-ivory file:text-xs">
      <?php if ($p['main_image']): ?><label class="flex items-center gap-2 text-xs"><input type="checkbox" name="remove_main" value="1" class="accent-rose-600"> Remove main image</label><?php endif; ?>
      <p class="text-[11px] text-taupe">Square (1:1) photos look best. JPG, PNG or WEBP up to 5 MB. Images are resized and optimised automatically.</p>
    </div>

    <div class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
      <h2 class="font-editorial text-lg">Gallery images</h2>
      <?php if ($gallery): ?>
      <div class="grid grid-cols-3 gap-2">
        <?php foreach ($gallery as $g): ?>
          <div class="space-y-1">
            <img src="<?= e(img_url($g['path'], 'sm')) ?>" alt="" class="aspect-square w-full rounded-lg object-cover border border-taupe/20">
            <?php if ($savedVariants): ?>
            <select name="gallery_variant[<?= (int)$g['id'] ?>]" aria-label="Shows for" title="Which option shows this photo" class="w-full px-1 py-0.5 rounded border border-taupe/40 text-[11px] bg-white">
              <option value="">All options</option>
              <?php foreach ($savedVariants as $sv): ?><option value="<?= (int)$sv['id'] ?>" <?= (int)($g['variant_id'] ?? 0) === (int)$sv['id'] ? 'selected' : '' ?>><?= e($sv['name']) ?></option><?php endforeach; ?>
            </select>
            <?php endif; ?>
            <div class="flex items-center justify-between gap-1">
              <input type="number" name="gallery_order[<?= (int)$g['id'] ?>]" value="<?= (int)$g['sort_order'] ?>" class="w-12 px-1 py-0.5 rounded border border-taupe/40 text-[11px]" title="Order">
              <label class="text-[11px] text-rose-700 flex items-center gap-1"><input type="checkbox" name="gallery_delete[]" value="<?= (int)$g['id'] ?>" class="accent-rose-600">Del</label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" data-preview-input="gallery" class="block w-full text-xs file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-charcoal file:text-ivory file:text-xs">
      <div data-preview="gallery" class="grid grid-cols-3 gap-2"></div>
      <p class="text-[11px] text-taupe">Add up to 12 extra photos at a time (back, side, on-model…).</p>
    </div>
  </div>
</form>
<?php admin_footer(); ?>
