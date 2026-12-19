<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(current_user() ? 'index.php' : 'login.php');
}

if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    if (current_user()) {
        set_flash('error', 'Your session expired before signing out. Please try again.');
        redirect('index.php');
    }
    redirect('login.php');
}

logout_user();
redirect('login.php?logged_out=1');
