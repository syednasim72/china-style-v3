<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

function product_delete_with_files(int $id): void
{
    $p = db_one('SELECT main_image FROM products WHERE id = ?', [$id]);
    if (!$p) {
        return;
    }
    $imgs = db_all('SELECT path FROM product_images WHERE product_id = ?', [$id]);
    db_exec('DELETE FROM products WHERE id = ?', [$id]); // gallery + variants cascade; order history keeps its own copy
    upload_delete($p['main_image']);
    foreach ($imgs as $i) {
        upload_delete($i['path']);
    }
}

if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'toggle' && $id) {
        db_exec('UPDATE products SET is_published = 1 - is_published WHERE id = ?', [$id]);
        flash('success', 'Product visibility updated.');
    } elseif ($action === 'delete' && $id) {
        product_delete_with_files($id);
        flash('success', 'Product deleted. Past orders still show the product name and price.');
    } elseif ($action === 'delete_samples') {
        $ids = array_column(db_all('SELECT id FROM products WHERE is_sample = 1'), 'id');
        foreach ($ids as $sid) {
            product_delete_with_files((int)$sid);
        }
        flash('success', count($ids) . ' sample products deleted.');
    } elseif ($action === 'bulk' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
        $ids = array_map('intval', $_POST['ids']);
        $op = (string)($_POST['bulk_op'] ?? '');
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($op === 'publish') {
            db_exec("UPDATE products SET is_published = 1 WHERE id IN ($in)", $ids);
        } elseif ($op === 'unpublish') {
            db_exec("UPDATE products SET is_published = 0 WHERE id IN ($in)", $ids);
        } elseif ($op === 'delete') {
            foreach ($ids as $bid) {
                product_delete_with_files($bid);
            }
        }
        flash('success', 'Updated ' . count($ids) . ' products.');
    }
    redirect('admin/products.php' . (!empty($_POST['return']) ? '?' . preg_replace('/[^A-Za-z0-9=&_%.\-+]/', '', (string)$_POST['return']) : ''));
}

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$filter = (string)($_GET['filter'] ?? '');
$catId = (int)($_GET['cat'] ?? 0);
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = like_escape($q);
    $params[] = like_escape($q);
}
if ($catId) {
    $where[] = 'p.category_id = ?';
    $params[] = $catId;
}
$filters = [
    'published' => 'p.is_published = 1',
    'hidden' => 'p.is_published = 0',
    'sample' => 'p.is_sample = 1',
    'out' => "(p.stock <= 0 OR p.stock_status = 'out_of_stock')",
    'featured' => 'p.is_featured = 1',
    'new' => 'p.is_new_arrival = 1',
    'best' => 'p.is_bestseller = 1',
    'offer' => 'p.is_offer = 1',
];
if (isset($filters[$filter])) {
    $where[] = $filters[$filter];
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)db_val("SELECT COUNT(*) FROM products p $whereSql", $params);
$per = 30;
$pages = max(1, (int)ceil($total / $per));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows = db_all("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id $whereSql ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$sampleCount = (int)db_val('SELECT COUNT(*) FROM products WHERE is_sample = 1');
$cats = catalog_categories(false);

admin_header('Products', 'products');
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
  <form method="get" class="flex flex-wrap gap-2 items-center">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU…" class="px-3.5 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm w-56">
    <select name="cat" class="px-3 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm" data-autosubmit>
      <option value="">All categories</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="filter" class="px-3 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm" data-autosubmit>
      <option value="">All products</option>
      <?php foreach (['published' => 'Published', 'hidden' => 'Hidden (drafts)', 'out' => 'Out of stock', 'featured' => 'Featured', 'new' => 'New arrivals', 'best' => 'Best sellers', 'offer' => 'Hot Deals (offer)', 'sample' => 'Sample products'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="<?= a_btn('secondary') ?>">Filter</button>
  </form>
  <a href="product-edit.php" class="<?= a_btn() ?>">+ Add Product</a>
</div>

<?php if ($sampleCount): ?>
<div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-sm flex flex-wrap items-center justify-between gap-3">
  <span class="text-amber-900"><strong><?= $sampleCount ?> sample products</strong> from the installer are in your shop. Delete them once you have added your own.</span>
  <form method="post" data-confirm="Delete all <?= $sampleCount ?> sample products? This cannot be undone.">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete_samples">
    <button class="<?= a_btn('danger') ?>">Delete all sample products</button>
  </form>
</div>
<?php endif; ?>

<form method="post" id="bulk-form" data-confirm-bulk>
  <?= csrf_field() ?><input type="hidden" name="action" value="bulk"><input type="hidden" name="return" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
  <div class="bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead>
        <tr class="bg-beige/70 uppercase tracking-wider text-[11px] border-b border-taupe/20">
          <th class="p-3 w-8"><input type="checkbox" data-check-all aria-label="Select all" class="accent-charcoal"></th>
          <th class="p-3">Product</th><th class="p-3">Category</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Labels</th><th class="p-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-beige">
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="p-10 text-center text-taupe">No products found. <a href="product-edit.php" class="underline text-charcoal">Add your first product</a>.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $p): $price = product_price($p); ?>
        <tr class="hover:bg-ivory/60">
          <td class="p-3"><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>" class="accent-charcoal" aria-label="Select <?= e($p['name']) ?>"></td>
          <td class="p-3">
            <div class="flex items-center gap-3">
              <img src="<?= e(img_url($p['main_image'], 'sm')) ?>" alt="" loading="lazy" class="w-11 h-11 rounded-lg object-cover border border-taupe/20 flex-shrink-0">
              <div class="min-w-0">
                <a href="product-edit.php?id=<?= (int)$p['id'] ?>" class="font-semibold hover:underline"><?= e($p['name']) ?></a>
                <span class="block text-[11px] text-taupe"><?= e($p['sku']) ?><?= (int)$p['is_sample'] ? ' • <span class="text-amber-700 font-semibold">SAMPLE</span>' : '' ?></span>
              </div>
            </div>
          </td>
          <td class="p-3 text-xs"><?= e($p['category_name']) ?></td>
          <td class="p-3"><span class="font-semibold"><?= money($price) ?></span><?php if ($price < (int)$p['regular_price']): ?><span class="block text-[11px] text-taupe line-through"><?= money($p['regular_price']) ?></span><?php endif; ?></td>
          <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-semibold <?= product_available_qty($p) <= 0 ? 'bg-rose-100 text-rose-800' : ((int)$p['stock'] <= 5 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') ?>"><?= $p['stock_status'] === 'out_of_stock' ? 'Out of stock' : (int)$p['stock'] ?></span></td>
          <td class="p-3 space-x-1 whitespace-nowrap text-[10px]">
            <?= (int)$p['is_published'] ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900">Published</span>' : '<span class="px-2 py-0.5 rounded bg-stone-200 text-stone-700">Hidden</span>' ?>
            <?= (int)$p['is_featured'] ? '<span class="px-2 py-0.5 rounded bg-charcoal text-ivory">Featured</span>' : '' ?>
            <?= (int)$p['is_new_arrival'] ? '<span class="px-2 py-0.5 rounded bg-beige">New</span>' : '' ?>
            <?= (int)$p['is_bestseller'] ? '<span class="px-2 py-0.5 rounded bg-bronze/20 text-bronzeDark">Best</span>' : '' ?>
            <?= (int)($p['is_offer'] ?? 0) ? '<span class="px-2 py-0.5 rounded bg-brand text-white">Deal</span>' : '' ?>
          </td>
          <td class="p-3 text-right whitespace-nowrap space-x-1">
            <a href="product-edit.php?id=<?= (int)$p['id'] ?>" class="<?= a_btn('small') ?>">Edit</a>
            <a href="<?= e(url('product/' . $p['slug'])) ?>" target="_blank" rel="noopener" class="<?= a_btn('small') ?>"><?= (int)$p['is_published'] ? 'View' : 'Preview' ?></a>
            <button type="submit" form="toggle-<?= (int)$p['id'] ?>" class="<?= a_btn('small') ?>"><?= (int)$p['is_published'] ? 'Unpublish' : 'Publish' ?></button>
            <button type="submit" form="delete-<?= (int)$p['id'] ?>" class="inline-flex items-center px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white text-xs transition">Delete</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($rows): ?>
  <div class="flex flex-wrap items-center gap-2 mt-3 text-sm">
    <span class="text-taupe text-xs">With selected:</span>
    <select name="bulk_op" class="px-3 py-2 rounded-lg bg-softwhite border border-taupe/35 text-sm">
      <option value="publish">Publish</option><option value="unpublish">Unpublish (hide)</option><option value="delete">Delete</option>
    </select>
    <button class="<?= a_btn('secondary') ?>">Apply</button>
    <span class="text-xs text-taupe ml-auto"><?= $total ?> products</span>
  </div>
  <?php endif; ?>
</form>
<?php foreach ($rows as $p): ?>
  <form id="toggle-<?= (int)$p['id'] ?>" method="post" class="hidden"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="return" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>"></form>
  <form id="delete-<?= (int)$p['id'] ?>" method="post" class="hidden" data-confirm="Delete “<?= e($p['name']) ?>”? Its images will be removed. Past orders keep their details."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="return" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>"></form>
<?php endforeach; ?>
<?php a_pagination($page, $pages); ?>
<?php admin_footer(); ?>
