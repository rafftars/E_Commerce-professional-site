<?php
/**
 * CLEAN&FAIRCOS - MY ACCOUNT  (/my-account)
 * =====================================================
 * Login-required page. Tabs: Profile | Orders | Change Password
 * POST: profile update ya password change (current password verify).
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$user = require_login();   // login nahi -> /login redirect

$tab = (string)($_GET['tab'] ?? 'profile');
if (!in_array($tab, ['profile', 'orders', 'password'], true)) {
    $tab = 'profile';
}

/* ================= POST ACTIONS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'profile') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if (mb_strlen($name) < 2) {
            flash('error', 'Please enter your name.');
        } else {
            $st = db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $st->execute([$name, $phone !== '' ? $phone : null, (int)$user['id']]);
            flash('success', 'Profile updated successfully.');
        }
        redirect('my-account');
    }

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $rowSt = db()->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $rowSt->execute([(int)$user['id']]);
        $hash = $rowSt->fetch()['password'] ?? '';

        if (!password_verify($current, $hash)) {
            flash('error', 'Current password ghalat hai.');
        } elseif (strlen($new) < 6) {
            flash('error', 'Naya password kam az kam 6 characters ka ho.');
        } elseif ($new !== $confirm) {
            flash('error', 'Naya password aur confirm match nahi kar rahe.');
        } else {
            $st = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
            $st->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            flash('success', 'Password changed successfully.');
        }
        redirect('my-account?tab=password');
    }
}

/* ================= ORDERS ================= */
$st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$st->execute([(int)$user['id']]);
$orders = $st->fetchAll();

$pageTitle = 'My Account - ' . setting('site_name', 'Clean&FairCos');
$noIndex   = true;

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">My Account</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card-panel">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="testi-card avatar" style="width: 52px; height: 52px; font-size: 20px;"><?= e(strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
                    <div>
                        <div class="fw-bold"><?= e($user['name']) ?></div>
                        <div class="small text-muted"><?= e($user['email']) ?></div>
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action px-0 border-0 <?= $tab === 'profile' ? 'text-primary fw-semibold' : '' ?>" href="<?= url('my-account?tab=profile') ?>"><i class="bi bi-person me-2"></i>Profile</a>
                    <a class="list-group-item list-group-item-action px-0 border-0 <?= $tab === 'orders' ? 'text-primary fw-semibold' : '' ?>" href="<?= url('my-account?tab=orders') ?>"><i class="bi bi-bag me-2"></i>My Orders</a>
                    <a class="list-group-item list-group-item-action px-0 border-0 <?= $tab === 'password' ? 'text-primary fw-semibold' : '' ?>" href="<?= url('my-account?tab=password') ?>"><i class="bi bi-shield-lock me-2"></i>Change Password</a>
                    <a class="list-group-item list-group-item-action px-0 border-0 text-danger" href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <?php if ($tab === 'profile'): ?>
                <div class="card-panel">
                    <h5 class="mb-3">Profile Details</h5>
                    <form action="<?= url('my-account') ?>" method="post" style="max-width: 520px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input class="form-control" type="text" name="name" value="<?= e($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input class="form-control" type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input class="form-control" type="email" value="<?= e($user['email']) ?>" disabled>
                            <div class="form-text">Email change ke liye support se contact karein.</div>
                        </div>
                        <button class="btn btn-main" type="submit">Save Changes</button>
                    </form>
                </div>

            <?php elseif ($tab === 'orders'): ?>
                <div class="card-panel">
                    <h5 class="mb-3">My Orders (<?= count($orders) ?>)</h5>
                    <?php if (!$orders): ?>
                        <div class="text-center py-4">
                            <p class="text-muted">Abhi koi order nahi.</p>
                            <a class="btn btn-main" href="<?= url('shop') ?>">Start Shopping</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $o): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($o['order_no']) ?></td>
                                            <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                            <td><?= money((float)$o['total']) ?></td>
                                            <td><span class="status-badge status-<?= e($o['order_status']) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
                                            <td><span class="status-badge status-<?= e($o['payment_status']) ?>"><?= e(ucfirst($o['payment_status'])) ?></span></td>
                                            <td><a class="btn btn-sm btn-outline-main px-3" href="<?= url('receipt/' . $o['order_no']) ?>">View</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="card-panel" style="max-width: 520px;">
                    <h5 class="mb-3">Change Password</h5>
                    <form action="<?= url('my-account') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <div class="mb-3">
                            <label class="form-label">Current Password *</label>
                            <input class="form-control" type="password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password *</label>
                            <input class="form-control" type="password" name="new_password" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password *</label>
                            <input class="form-control" type="password" name="confirm_password" required minlength="6">
                        </div>
                        <button class="btn btn-main" type="submit">Update Password</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
