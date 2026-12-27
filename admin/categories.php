<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$editId = (int)($_GET['edit'] ?? 0);
$errors = [];
if (is_post()) {
    $action = (string)($_POST['action'] ?? 'save');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete' && $id) {
        $count = (int)db_val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
        if ($count > 0) {
            flash('error', 'This category still has ' . $count . ' products. Move or delete them first.');
        } else {
            $img = db_val('SELECT image FROM categories WHERE id = ?', [$id]);
            db_exec('DELETE FROM categories WHERE id = ?', [$id]);
            upload_delete($img ?: null);
            flash('success', 'Category deleted.');
        }
        redirect('admin/categories.php');
    }
    $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 80));
    $slug = slugify((string)($_POST['slug'] ?? '') ?: $name);
    if (mb_strlen($name) < 2) {
        $errors[] = 'Category name is required.';
    }
    if (db_val('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $id])) {
        $errors[] = 'Another category already uses the web address “' . $slug . '”.';
    }
    $image = $id ? db_val('SELECT image FROM categories WHERE id = ?', [$id]) : null;
    $oldImage = $image;
    $files = upload_files_list($_FILES['image'] ?? null);
    if (!$errors && $files) {
        $r = upload_image($files[0], 'site', 1400);
        if ($r['ok']) {
            $image = $r['path'];
        } else {
            $errors[] = 'Image: ' . $r['error'];
        }
    }
    if (!empty($_POST['remove_image'])) {
        $image = null;
    }
    if (!$errors) {
        $vals = [$name, $slug, trim(mb_substr((string)($_POST['tagline'] ?? ''), 0, 160)), trim((string)($_POST['description'] ?? '')), $image, (int)($_POST['sort_order'] ?? 0), !empty($_POST['is_active']) ? 1 : 0];
        if ($id) {
            db_exec('UPDATE categories SET name=?, slug=?, tagline=?, description=?, image=?, sort_order=?, is_active=? WHERE id=?', array_merge($vals, [$id]));
        } else {
            db_exec('INSERT INTO categories (name, slug, tagline, description, image, sort_order, is_active) VALUES (?,?,?,?,?,?,?)', $vals);
        }
        if ($oldImage && $oldImage !== $image) {
            upload_delete($oldImage);
        }
        flash('success', 'Category saved.');
        redirect('admin/categories.php');
    }
    $editId = $id;
}
$cats = catalog_categories(false);
$edit = $editId ? db_one('SELECT * FROM categories WHERE id = ?', [$editId]) : null;
$f = $edit ?: ['id' => 0, 'name' => '', 'slug' => '', 'tagline' => '', 'description' => '', 'image' => null, 'sort_order' => count($cats) + 1, 'is_active' => 1];
if ($errors) {
    $f = array_merge($f, array_intersect_key($_POST, $f));
}
$ic = a_input_class();
admin_header('Categories', 'categories');
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-7 bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
    <table class="w-full text-sm text-left">
      <thead><tr class="bg-beige/70 uppercase tracking-wider text-[11px]"><th class="p-3">Category</th><th class="p-3">Products</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th></tr></thead>
      <tbody class="divide-y divide-beige">
      <?php foreach ($cats as $c): $count = (int)db_val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$c['id']]); ?>
        <tr>
          <td class="p-3"><span class="font-semibold"><?= e($c['name']) ?></span><span class="block text-[11px] text-taupe">/category/<?= e($c['slug']) ?></span></td>
          <td class="p-3"><?= $count ?></td>
          <td class="p-3"><?= (int)$c['is_active'] ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 text-xs">Visible</span>' : '<span class="px-2 py-0.5 rounded bg-stone-200 text-xs">Hidden</span>' ?></td>
          <td class="p-3 text-right whitespace-nowrap space-x-1">
            <a href="?edit=<?= (int)$c['id'] ?>" class="<?= a_btn('small') ?>">Edit</a>
            <form method="post" class="inline" data-confirm="Delete category “<?= e($c['name']) ?>”?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="inline-flex items-center px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white text-xs" <?= $count ? 'disabled title="Has products"' : '' ?>>Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="lg:col-span-5">
    <form method="post" enctype="multipart/form-data" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3" data-loading-form>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
      <h2 class="font-editorial text-lg"><?= $f['id'] ? 'Edit category' : 'Add a category' ?></h2>
      <?php foreach ($errors as $err): ?><p class="text-sm text-rose-700">• <?= e($err) ?></p><?php endforeach; ?>
      <label class="block text-xs uppercase tracking-wider font-medium">Name *<input name="name" required value="<?= e($f['name']) ?>" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Web address<input name="slug" value="<?= e($f['slug']) ?>" placeholder="auto from name" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Small label<input name="tagline" value="<?= e($f['tagline']) ?>" placeholder="e.g. 01 / Eyewear Edit" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Description<textarea name="description" rows="2" class="mt-1 <?= $ic ?>"><?= e($f['description']) ?></textarea></label>
      <div>
        <span class="block text-xs uppercase tracking-wider font-medium mb-1">Homepage image</span>
        <?php if ($f['image']): ?><img src="<?= e(img_url($f['image'], 'sm')) ?>" alt="" class="w-32 h-24 object-cover rounded-lg mb-2"><label class="flex items-center gap-2 text-xs mb-2"><input type="checkbox" name="remove_image" value="1"> Remove image</label><?php endif; ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-charcoal file:text-ivory">
        <p class="text-[11px] text-taupe mt-1">If empty, the first product photo in this category is used.</p>
      </div>
      <div class="flex items-center gap-4">
        <label class="block text-xs uppercase tracking-wider font-medium w-28">Order<input type="number" name="sort_order" value="<?= (int)$f['sort_order'] ?>" class="mt-1 <?= $ic ?>"></label>
        <label class="flex items-center gap-2 text-sm mt-4"><input type="checkbox" name="is_active" value="1" <?= (int)$f['is_active'] ? 'checked' : '' ?> class="accent-charcoal"> Visible on store</label>
      </div>
      <div class="flex gap-2 pt-1">
        <button class="<?= a_btn() ?>">Save Category</button>
        <?php if ($f['id']): ?><a href="categories.php" class="<?= a_btn('secondary') ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php admin_footer(); ?>
