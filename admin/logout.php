<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (is_post()) {
    csrf_require();
    admin_logout();
    flash('success', 'You have been signed out.');
}
redirect('admin/login.php');
