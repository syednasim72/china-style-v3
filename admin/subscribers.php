<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    db_exec('DELETE FROM newsletter_subscribers WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    flash('success', 'Subscriber removed.');
    redirect('admin/subscribers.php');
}
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Subscribed at']);
    foreach (db_all('SELECT email, created_at FROM newsletter_subscribers ORDER BY id DESC') as $r) {
        fputcsv($out, [$r['email'], $r['created_at']]);
    }
    exit;
}
$rows = db_all('SELECT * FROM newsletter_subscribers ORDER BY id DESC LIMIT 500');
$total = (int)db_val('SELECT COUNT(*) FROM newsletter_subscribers');
admin_header('Newsletter Subscribers', 'subscribers');
?>
<div class="flex items-center justify-between mb-4">
  <p class="text-sm text-taupe"><?= $total ?> people joined your private list from the homepage.</p>
  <a href="?export=csv" class="<?= a_btn('secondary') ?>">⬇ Export CSV</a>
</div>
<div class="bg-softwhite rounded-xl border border-taupe/25 overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead><tr class="bg-beige/70 uppercase tracking-wider text-[11px]"><th class="p-3">Email</th><th class="p-3">Date</th><th class="p-3"></th></tr></thead>
    <tbody class="divide-y divide-beige">
      <?php if (!$rows): ?><tr><td colspan="3" class="p-8 text-center text-taupe">No subscribers yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr><td class="p-3"><?= e($r['email']) ?></td><td class="p-3 text-xs"><?= e(fmt_date($r['created_at'])) ?></td>
        <td class="p-3 text-right"><form method="post" data-confirm="Remove <?= e($r['email']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-xs text-rose-700 hover:underline">Remove</button></form></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php admin_footer(); ?>
