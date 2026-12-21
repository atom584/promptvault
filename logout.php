<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$loginTarget = (($user['role'] ?? '') === 'admin' || ($_COOKIE['pv_last_portal'] ?? '') === 'admin') ? 'admin-login.php' : 'login.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect($user ? 'index.php' : $loginTarget);
}

if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    if ($user) {
        set_flash('error', 'Your session expired before signing out. Please try again.');
        redirect('index.php');
    }
    redirect($loginTarget);
}

logout_user();
redirect($loginTarget . '?logged_out=1');
