<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
    session_regenerate_id(true);
    flash('You have been logged out.', 'info');
}
redirect('index.php');
