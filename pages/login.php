<?php
/**
 * CLEAN&FAIRCOS - CUSTOMER LOGIN  (/login)
 * =====================================================
 * - Email YA username se login
 * - Login attempt limits (throttling) - brute force protection
 * - password_verify() bcrypt hash check
 * - Login ke baad intended page par redirect (agar tha)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

/* Already logged in? */
if (current_user()) {
    redirect('my-account');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identity === '' || $password === '') {
        flash('error', 'Email aur password dono zaroori hain.');
        redirect('login');
    }

    if (is_login_locked($identity)) {
        flash('error', 'Bohat zyada login attempts. 10 minutes baad dobara koshish karein.');
        redirect('login');
    }

    if (login_customer($identity, $password)) {
        clear_login_attempts($identity);
        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        /* Login BOOT SEQUENCE flag - agla page 3 sec ka boot screen
           (equalizer + progress bar) dikhaye ga (sweetalert.js) */
        $_SESSION['boot_seq'] = 'customer';
        if ($intended && str_starts_with($intended, '/')) {
            redirect_raw($intended);
        }
        redirect('my-account');
    }

    record_login_attempt($identity);
    flash('error', 'Ghalat email/username ya password.');
    redirect('login');
}

$pageTitle = 'Login - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Login to your Clean&FairCos account to track orders and manage your profile.';
$noIndex   = true;

include ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="auth-card">
        <div class="text-center mb-4">
            <a href="<?= url('') ?>"><img src="<?= asset('images/logo.png') ?>" alt="Clean&FairCos" style="height: 44px;"></a>
            <h4 class="mt-3 mb-1">Welcome Back</h4>
            <p class="text-muted small">Login to continue shopping</p>
        </div>
        <form action="<?= url('login') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email or Username</label>
                <input class="form-control" type="text" name="email" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required>
            </div>
            <button class="btn btn-main w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Login</button>
        </form>
        <div class="text-center mt-3 small">
            Naya account banayein? <a href="<?= url('register') ?>" class="fw-semibold">Register here</a>
        </div>
        <hr>
        <div class="small text-muted text-center">
            Demo customer: <strong>ayesha@example.com</strong> / <strong>123456</strong>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
