<?php
/**
 * CLEAN&FAIRCOS - ADMIN LOGIN  (/admin/login)
 * =====================================================
 * Standalone login page (sidebar layout nahi).
 * - Sirf role='admin' users login kar sakte hain
 * - Brute force protection (login throttling)
 * - Login ke baad /admin dashboard
 */
if (!defined('NURA')) { http_response_code(403); exit; }

/* Already admin? dashboard par bhejo */
if (current_admin()) {
    redirect('admin');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identity === '' || $password === '') {
        flash('error', 'Username/email aur password dono zaroori hain.');
        redirect('admin/login');
    }

    if (is_login_locked($identity)) {
        flash('error', 'Bohat zyada failed attempts. 10 minutes baad try karein.');
        redirect('admin/login');
    }

    if (login_admin($identity, $password)) {
        clear_login_attempts($identity);
        /* Login BOOT SEQUENCE flag - dashboard 3 sec ka boot screen
           (equalizer + progress bar) dikhaye ga (sweetalert.js) */
        $_SESSION['boot_seq'] = 'admin';
        redirect('admin');
    }

    record_login_attempt($identity);
    flash('error', 'Ghalat credentials ya aap admin nahi hain.');
    redirect('admin/login');
}

$pageTitle = 'Admin Login';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="<?= asset('images/favicon.png') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sweetalert.css') ?>">
</head>
<body class="admin-body">
<div class="admin-login-wrap">
    <div class="admin-login-card">
        <div class="text-center mb-4">
            <img src="<?= asset('images/logo.png') ?>" alt="Clean&FairCos" style="height: 46px;">
            <h5 class="mt-3 mb-0">Admin Panel</h5>
            <p class="text-muted small">Sirf authorized administrators</p>
        </div>

        <?php show_flashes(); ?>

        <form action="<?= url('admin/login') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                    <input class="form-control" type="text" name="identity" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                    <input class="form-control" type="password" name="password" required>
                </div>
            </div>
            <button class="btn btn-primary-adm w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Login to Dashboard</button>
        </form>

        <div class="text-center mt-4 small">
            <a href="<?= url('') ?>" class="text-muted"><i class="bi bi-arrow-left me-1"></i>Back to store</a>
        </div>
        <hr>
        <div class="small text-muted text-center">
            Demo: <strong>admin</strong> / <strong>admin123</strong>
        </div>
    </div>
</div>
<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/sweetalert.js') ?>"></script>
</body>
</html>
