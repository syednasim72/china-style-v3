<?php
declare(strict_types=1);
require __DIR__ . '/_inc/init.php';

$me = (int)$ADMIN['id'];
if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'password') {
        $row = db_one('SELECT * FROM admins WHERE id = ?', [$me]);
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        $problem = password_problem($new, $row['username']);
        if (!password_verify($cur, $row['password_hash'])) {
            flash('error', 'Your current password is not correct.');
        } elseif ($problem) {
            flash('error', $problem);
        } elseif ($new !== (string)($_POST['confirm'] ?? '')) {
            flash('error', 'The new passwords do not match.');
        } else {
            db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
    } elseif ($action === 'profile') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 100));
        $email = trim((string)($_POST['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Email is not valid.');
        } else {
            db_exec('UPDATE admins SET name = ?, email = ? WHERE id = ?', [$name, $email ?: null, $me]);
            flash('success', 'Profile saved.');
        }
    } elseif ($action === 'add') {
        $u = trim((string)($_POST['username'] ?? ''));
        $pw = (string)($_POST['password'] ?? '');
        $problem = password_problem($pw, $u);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u)) {
            flash('error', 'Username must be 3–50 letters, numbers, dots, dashes or underscores.');
        } elseif (db_val('SELECT id FROM admins WHERE username = ?', [$u])) {
            flash('error', 'That username is already taken.');
        } elseif ($problem) {
            flash('error', $problem);
        } else {
            db_exec('INSERT INTO admins (username, name, password_hash) VALUES (?, ?, ?)', [$u, trim(mb_substr((string)($_POST['name'] ?? ''), 0, 100)) ?: $u, password_hash($pw, PASSWORD_DEFAULT)]);
            flash('success', 'Admin account “' . $u . '” created.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $me) {
            flash('error', 'You cannot delete your own account while signed in.');
        } else {
            db_exec('DELETE FROM admins WHERE id = ?', [$id]);
            flash('success', 'Admin account removed.');
        }
    }
    redirect('admin/account.php');
}
$admins = db_all('SELECT id, username, name, email, last_login_at, created_at FROM admins ORDER BY id');
$self = db_one('SELECT * FROM admins WHERE id = ?', [$me]);
$ic = a_input_class();
admin_header('Admin Accounts', 'account');
?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-5xl">
  <form method="post" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <h2 class="font-editorial text-lg">Change your password</h2>
    <label class="block text-xs uppercase tracking-wider font-medium">Current password<input type="password" name="current" required autocomplete="current-password" class="mt-1 <?= $ic ?>"></label>
    <label class="block text-xs uppercase tracking-wider font-medium">New password<input type="password" name="new" required minlength="10" autocomplete="new-password" class="mt-1 <?= $ic ?>"></label>
    <label class="block text-xs uppercase tracking-wider font-medium">Repeat new password<input type="password" name="confirm" required minlength="10" autocomplete="new-password" class="mt-1 <?= $ic ?>"></label>
    <p class="text-[11px] text-taupe">At least 10 characters with letters and numbers.</p>
    <button class="<?= a_btn() ?>">Change password</button>
  </form>

  <form method="post" class="bg-softwhite p-5 rounded-xl border border-taupe/25 space-y-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2 class="font-editorial text-lg">Your profile</h2>
    <p class="text-sm">Username: <strong><?= e($self['username']) ?></strong></p>
    <label class="block text-xs uppercase tracking-wider font-medium">Display name<input name="name" value="<?= e($self['name']) ?>" class="mt-1 <?= $ic ?>"></label>
    <label class="block text-xs uppercase tracking-wider font-medium">Email<input type="email" name="email" value="<?= e((string)$self['email']) ?>" class="mt-1 <?= $ic ?>"></label>
    <button class="<?= a_btn('secondary') ?>">Save profile</button>
  </form>

  <div class="bg-softwhite p-5 rounded-xl border border-taupe/25 lg:col-span-2">
    <h2 class="font-editorial text-lg mb-3">All admin accounts</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead><tr class="uppercase tracking-wider text-[11px] text-taupe border-b border-beige"><th class="py-2">Username</th><th class="py-2">Name</th><th class="py-2">Last sign-in</th><th class="py-2"></th></tr></thead>
        <tbody class="divide-y divide-beige">
        <?php foreach ($admins as $a): ?>
          <tr>
            <td class="py-2.5 font-semibold"><?= e($a['username']) ?><?= (int)$a['id'] === $me ? ' <span class="text-[10px] text-taupe">(you)</span>' : '' ?></td>
            <td class="py-2.5"><?= e($a['name']) ?></td>
            <td class="py-2.5 text-xs"><?= e(fmt_date($a['last_login_at']) ?: 'Never') ?></td>
            <td class="py-2.5 text-right"><?php if ((int)$a['id'] !== $me): ?><form method="post" data-confirm="Remove admin “<?= e($a['username']) ?>”?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="text-xs text-rose-700 hover:underline">Remove</button></form><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <form method="post" class="grid sm:grid-cols-4 gap-3 items-end mt-5 pt-5 border-t border-beige">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <label class="block text-xs uppercase tracking-wider font-medium">New username<input name="username" required class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Name<input name="name" class="mt-1 <?= $ic ?>"></label>
      <label class="block text-xs uppercase tracking-wider font-medium">Password<input type="password" name="password" required minlength="10" autocomplete="new-password" class="mt-1 <?= $ic ?>"></label>
      <button class="<?= a_btn() ?>">Add admin</button>
    </form>
  </div>
</div>
<?php admin_footer(); ?>
