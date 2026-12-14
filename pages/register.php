<?php
/**
 * CLEAN&FAIRCOS - REGISTER  (/register)
 * =====================================================
 * Naya customer account - password bcrypt hash, email unique,
 * auto-login after successful registration.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

if (current_user()) {
    redirect('my-account');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100)              $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))                  $errors[] = 'Please enter a valid email address.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Phone number format sahi nahi hai.';
    if (strlen($password) < 6)                                       $errors[] = 'Password kam az kam 6 characters ka hona chahiye.';
    if ($password !== $confirm)                                      $errors[] = 'Password aur confirm password match nahi kar rahe.';

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'Ye email pehle se registered hai. Login karein ya doosra email use karein.';
        }
    }

    if (!$errors) {
        $st = db()->prepare(
            "INSERT INTO users (name, email, phone, password, role, is_active, created_at)
             VALUES (?, ?, ?, ?, 'customer', 1, ?)"
        );
        $st->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);

        /* Auto login */
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)db()->lastInsertId();
        flash('success', 'Account ban gaya! Welcome to ' . setting('site_name', 'Clean&FairCos') . '.');
        redirect('my-account');
    }

    flash('error', implode(' ', $errors));
    redirect('register');
}

$pageTitle = 'Create Account - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Register a free Clean&FairCos account - track orders, save your details and check out faster.';
$noIndex   = true;

include ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="auth-card">
        <div class="text-center mb-4">
            <a href="<?= url('') ?>"><img src="<?= asset('images/logo.png') ?>" alt="Clean&FairCos" style="height: 44px;"></a>
            <h4 class="mt-3 mb-1">Create Account</h4>
            <p class="text-muted small">30 seconds me register karein</p>
        </div>
        <form action="<?= url('register') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Full Name *</label>
                <input class="form-control" type="text" name="name" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email *</label>
                <input class="form-control" type="email" name="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone (optional)</label>
                <input class="form-control" type="tel" name="phone" placeholder="0300-1234567">
            </div>
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label">Password *</label>
                    <input class="form-control" type="password" name="password" required minlength="6">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Confirm *</label>
                    <input class="form-control" type="password" name="password_confirm" required minlength="6">
                </div>
            </div>
            <button class="btn btn-main w-100" type="submit"><i class="bi bi-person-plus me-1"></i> Create Account</button>
        </form>
        <div class="text-center mt-3 small">
            Pehle se account hai? <a href="<?= url('login') ?>" class="fw-semibold">Login here</a>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
