<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$editId = (int)($_GET['edit'] ?? 0);
if (is_post()) {
    $action = (string)($_POST['action'] ?? 'save');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        db_exec('DELETE FROM reviews WHERE id = ?', [$id]);
        flash('success', 'Review deleted.');
    } elseif ($action === 'toggle') {
        db_exec('UPDATE reviews SET is_published = 1 - is_published WHERE id = ?', [$id]);
        flash('success', 'Review visibility updated.');
    } else {
        $name = trim(mb_substr((string)($_POST['customer_name'] ?? ''), 0, 100));
        $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, 1000));
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        if (mb_strlen($name) < 2 || mb_strlen($body) < 5) {
            flash('error', 'Customer name and review text are required.');
            redirect('admin/reviews.php' . ($id ? '?edit=' . $id : ''));
        }
        $vals = [$name, trim(mb_substr((string)($_POST['location'] ?? ''), 0, 80)), trim(mb_substr((string)($_POST['product_name'] ?? ''), 0, 160)), $rating, $body, !empty($_POST['is_published']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0)];
        if ($id) {
            db_exec('UPDATE reviews SET customer_name=?, location=?, product_name=?, rating=?, body=?, is_published=?, sort_order=? WHERE id=?', array_merge($vals, [$id]));
        } else {
            db_exec('INSERT INTO reviews (customer_name, location, product_name, rating, body, is_published, sort_order) VALUES (?,?,?,?,?,?,?)', $vals);
        }
        flash('success', 'Review saved.');
    }
    redirect('admin/reviews.php');
}
$rows = db_all('SELECT * FROM reviews ORDER BY sort_order, id DESC');
$f = $editId ? db_one('SELECT * FROM reviews WHERE id = ?', [$editId]) : null;
$f = $f ?: ['id' => 0, 'customer_name' => '', 'location' => '', 'product_name' => '', 'rating' => 5, 'body' => '', 'is_published' => 1, 'sort_order' => 0];
$ic = a_input_class();
admin_header('Customer Reviews', 'reviews');
?>
<p class="text-sm text-taupe mb-4">Add genuine feedback from your real customers (for example from Facebook or WhatsApp). The reviews section on the homepage is hidden until at least one review is published.</p>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-7 space-y-3">
    <?php if (!$rows): ?><div class="bg-softwhite p-8 rounded-xl border border-taupe/25 text-center text-taupe text-sm">No reviews yet.</div><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <div class="bg-softwhite p-4 rounded-xl border border-taupe/25">
        <div class="flex justify-between gap-3">
          <div><span class="text-bronze text-xs"><?= str_repeat('★', (int)$r['rating']) ?></span> <span class="font-semibold text-sm"><?= e($r['customer_name']) ?></span> <span class="text-xs text-taupe"><?= e($r['location']) ?> • <?= e($r['product_name']) ?></span></div>
          <?= (int)$r['is_published'] ? '<span class="text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 h-fit">Published</span>' : '<span class="text-[10px] px-2 py-0.5 rounded bg-stone-200 h-fit">Hidden</span>' ?>
        </div>
        <p class="text-sm mt-2 italic">“<?= e($r['body']) ?>”</p>
        <div class="flex gap-2 mt-3">
          <a href="?edit=<?= (int)$r['id'] ?>" class="<?= a_btn('small') ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="<?= a_btn('small') ?>"><?= (int)$r['is_published'] ? 'Hide' : 'Publish' ?></button></form>
          <form method="post" data-confirm="Delete this review?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="inline-flex items-center px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white text-xs">Delete</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <form method="post" class="lg:col-span-5 bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3 h-fit">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
    <h2 class="font-editorial text-lg"><?= $f['id'] ? 'Edit review' : 'Add a review' ?></h2>
    <label class="block text-xs uppercase tracking-wider font-medium">Customer name *<input name="customer_name" required value="<?= e($f['customer_name']) ?>" placeholder="e.g. Nusrat J." class="mt-1 <?= $ic ?>"></label>
    <div class="grid grid-cols-2 gap-3">
      <label class="block text-xs uppercase tracking-wider font-medium">City<input name="location" value="<?= e($f['location']) ?>" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Rating
        <select name="rating" class="mt-1 <?= $ic ?>"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)$f['rating'] === $i ? 'selected' : '' ?>><?= $i ?> stars</option><?php endfor; ?></select></label>
    </div>
    <label class="block text-xs uppercase tracking-wider font-medium">Product<input name="product_name" value="<?= e($f['product_name']) ?>" class="mt-1 <?= $ic ?>"></label>
    <label class="block text-xs uppercase tracking-wider font-medium">Review text *<textarea name="body" rows="4" required maxlength="1000" class="mt-1 <?= $ic ?>"><?= e($f['body']) ?></textarea></label>
    <div class="flex items-center gap-4">
      <label class="block text-xs uppercase tracking-wider font-medium w-24">Order<input type="number" name="sort_order" value="<?= (int)$f['sort_order'] ?>" class="mt-1 <?= $ic ?>"></label>
      <label class="flex items-center gap-2 text-sm mt-4"><input type="checkbox" name="is_published" value="1" <?= (int)$f['is_published'] ? 'checked' : '' ?> class="accent-charcoal"> Published</label>
    </div>
    <div class="flex gap-2"><button class="<?= a_btn() ?>">Save Review</button><?php if ($f['id']): ?><a href="reviews.php" class="<?= a_btn('secondary') ?>">Cancel</a><?php endif; ?></div>
  </form>
</div>
<?php admin_footer(); ?>
