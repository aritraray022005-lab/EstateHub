<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
    session_regenerate_id(true);
    flash('You have been signed out of the admin portal.', 'info');
    redirect('admin-login.php');
}
redirect('admin-login.php');
