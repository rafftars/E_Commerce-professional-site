<?php
/**
 * CLEAN&FAIRCOS - ADMIN HEADER LAYOUT
 * =====================================================
 * HAR admin page isay include karta hai (sab se pehli line):
 *   $admin = require_admin();     // bina login -> /admin/login redirect
 *   include ROOT_PATH . '/admin/includes/admin-header.php';
 *
 * $adminPage variable se sidebar me active link highlight hota hai.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$admin = require_admin();   // SERVER-SIDE AUTH - har page par
$adminPage = $adminPage ?? '';
$pageTitle = ($pageTitle ?? 'Dashboard') . ' - Clean&FairCos Admin';

/* LOGIN BOOT SEQUENCE: one-time flag (admin login ke baad pehle page par) */
$bootSeq = ($_SESSION['boot_seq'] ?? null) === 'admin' ? 'admin' : '';
if ($bootSeq) { unset($_SESSION['boot_seq']); }

/* sidebar badge counts */
ensure_reviews_table();
$pendingOrders   = (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$slipPayments    = (int)db()->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'submitted'")->fetchColumn();
$unreadMessages  = (int)db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
$pendingReviews  = (int)db()->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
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
<body class="admin-body"<?= $bootSeq ? ' data-boot="admin" data-boot-name="' . e($admin['name']) . '"' : '' ?>>
<div class="admin-wrapper">

    <!-- ============ SIDEBAR ============ -->
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="brand" href="<?= url('admin') ?>">
            <img src="<?= asset('images/favicon.png') ?>" alt="Clean&FairCos"> Clean&FairCos
        </a>

        <div class="nav-label">Main</div>
        <a class="nav-item <?= $adminPage === 'dashboard' ? 'active' : '' ?>" href="<?= url('admin') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-item <?= $adminPage === 'orders' ? 'active' : '' ?>" href="<?= url('admin/orders') ?>"><i class="bi bi-bag-check"></i> Orders
            <?php if ($pendingOrders): ?><span class="badge-count"><?= $pendingOrders ?></span><?php endif; ?></a>
        <a class="nav-item <?= $adminPage === 'payments' ? 'active' : '' ?>" href="<?= url('admin/payments') ?>"><i class="bi bi-cash-coin"></i> Payments
            <?php if ($slipPayments): ?><span class="badge-count"><?= $slipPayments ?></span><?php endif; ?></a>

        <div class="nav-label">Catalog</div>
        <a class="nav-item <?= $adminPage === 'products' ? 'active' : '' ?>" href="<?= url('admin/products') ?>"><i class="bi bi-box-seam"></i> Products</a>
        <a class="nav-item <?= $adminPage === 'categories' ? 'active' : '' ?>" href="<?= url('admin/categories') ?>"><i class="bi bi-tags"></i> Categories</a>
        <a class="nav-item <?= $adminPage === 'banners' ? 'active' : '' ?>" href="<?= url('admin/banners') ?>"><i class="bi bi-image"></i> Banners</a>

        <div class="nav-label">People</div>
        <a class="nav-item <?= $adminPage === 'customers' ? 'active' : '' ?>" href="<?= url('admin/customers') ?>"><i class="bi bi-people"></i> Customers</a>
        <a class="nav-item <?= $adminPage === 'reviews' ? 'active' : '' ?>" href="<?= url('admin/reviews') ?>"><i class="bi bi-star"></i> Reviews
            <?php if ($pendingReviews): ?><span class="badge-count"><?= $pendingReviews ?></span><?php endif; ?></a>
        <a class="nav-item <?= $adminPage === 'messages' ? 'active' : '' ?>" href="<?= url('admin/messages') ?>"><i class="bi bi-envelope"></i> Messages
            <?php if ($unreadMessages): ?><span class="badge-count"><?= $unreadMessages ?></span><?php endif; ?></a>

        <div class="nav-label">System</div>
        <a class="nav-item <?= $adminPage === 'settings' ? 'active' : '' ?>" href="<?= url('admin/settings') ?>"><i class="bi bi-gear"></i> Settings</a>
        <a class="nav-item" href="<?= url('') ?>" target="_blank"><i class="bi bi-shop"></i> View Store</a>
        <a class="nav-item text-warning" href="<?= url('admin/logout') ?>" data-confirm="Logout from admin panel?" data-confirm-yes="Yes, logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </aside>

    <!-- ============ MAIN ============ -->
    <div class="admin-main">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <strong><?= e($admin['name']) ?></strong>
                <span class="badge bs-pink">Admin</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a class="btn btn-sm btn-outline-secondary" href="<?= url('') ?>" target="_blank">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Store
                </a>
                <a class="btn btn-sm btn-outline-danger" href="<?= url('admin/logout') ?>" data-confirm="Logout from admin panel?" data-confirm-yes="Yes, logout"><i class="bi bi-power"></i> Logout</a>
            </div>
        </div>

        <div class="admin-content">
            <?php show_flashes(); ?>
