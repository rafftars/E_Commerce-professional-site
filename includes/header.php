<?php
/**
 * CLEAN&FAIRCOS - HEADER (storefront layout top)
 * =====================================================
 * Har storefront page isay include karta hai:
 *   include ROOT_PATH . '/includes/header.php';
 *
 * Pages ye variables set kar sakte hain (SEO ke liye):
 *   $pageTitle  - browser tab title (unique per page)
 *   $metaDesc   - meta description
 *   $canonical  - canonical URL (default: current clean URL)
 *   $ogType     - Open Graph type (default website)
 *   $ogImage    - Open Graph image (default logo)
 *   $noIndex    - true ho to search engines se hide
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$routePath  = $nuraRoutePath ?? '';
$pageTitle  = $pageTitle ?? (setting('site_name', 'Clean&FairCos') . ' - ' . setting('site_tagline', 'Pure Beauty, Naturally'));
$metaDesc   = $metaDesc ?? 'Clean&FairCos - Pakistani online beauty store. Shop Korean-inspired skincare, face wash, serums, moisturizers, body and hair care with COD all over Pakistan.';
$canonical  = $canonical ?? full_url(url($routePath));
$ogType     = $ogType ?? 'website';
$ogImage    = $ogImage ?? full_url(asset('images/logo.png'));
$noIndex    = $noIndex ?? false;
$user       = current_user();
$cartCount  = cart_count();
$cats       = all_categories();

/* LOGIN BOOT SEQUENCE: one-time flag (sirf login ke baad pehle page par) */
$bootSeq  = $_SESSION['boot_seq'] ?? null;
$bootName = '';
if ($bootSeq === 'customer') {
    unset($_SESSION['boot_seq']);
    $bootName = $user['name'] ?? '';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <?php if ($noIndex): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="canonical" href="<?= e($canonical) ?>">

    <!-- Open Graph (social sharing) -->
    <meta property="og:site_name" content="<?= e(setting('site_name', 'Clean&FairCos')) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= asset('images/favicon.png') ?>">

    <!-- Fonts + Bootstrap + Icons (local files - internet ki zaroorat nahi) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sweetalert.css') ?>">

    <!-- Organization structured data (SEO) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": <?= json_encode(setting('site_name', 'Clean&FairCos')) ?>,
        "url": <?= json_encode(full_url(url(''))) ?>,
        "logo": <?= json_encode(full_url(asset('images/logo.png'))) ?>,
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": <?= json_encode(setting('phone', '')) ?>,
            "contactType": "customer service"
        }
    }
    </script>
</head>
<body<?= $bootSeq === 'customer' ? ' data-boot="customer" data-boot-name="' . e($bootName) . '"' : '' ?>>

<!-- ===== ANNOUNCEMENT BAR ===== -->
<div class="topbar">
    <div class="container d-flex align-items-center justify-content-between">
        <div class="topbar-ticker">
            <i class="bi bi-megaphone-fill me-2"></i>
            <span><?= e(setting('announcement', 'Free Shipping on orders over Rs. 2,500')) ?></span>
        </div>
        <div class="topbar-phone">
            <i class="bi bi-telephone-fill me-1"></i> <?= e(setting('phone', '')) ?>
        </div>
    </div>
</div>

<!-- ===== HEADER ===== -->
<header class="bg-white shadow-sm sticky-top">
    <div class="container header-main d-flex align-items-center gap-3">
        <a class="logo-brand" href="<?= url('') ?>">
            <img src="<?= asset('images/logo.png') ?>" alt="<?= e(setting('site_name', 'Clean&FairCos')) ?>">
        </a>

        <!-- Search -->
        <form class="header-search d-none d-md-flex" action="<?= url('shop') ?>" method="get">
            <input type="text" name="q" placeholder="Start typing to search..." value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
        </form>

        <div class="header-actions ms-auto">
            <a class="header-action" href="<?= url('track-order') ?>">
                <i class="bi bi-truck"></i><span class="d-none d-xl-inline">Track Order</span>
            </a>
            <div class="dropdown">
                <a class="header-action dropdown-toggle" href="<?= $user ? url('my-account') : url('login') ?>"
                   data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person"></i><span class="d-none d-xl-inline"><?= $user ? e($user['name']) : 'Account' ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($user): ?>
                        <li><a class="dropdown-item" href="<?= url('my-account') ?>"><i class="bi bi-person me-2"></i>My Account</a></li>
                        <li><a class="dropdown-item" href="<?= url('my-account?tab=orders') ?>"><i class="bi bi-bag me-2"></i>My Orders</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('logout') ?>" data-confirm="Logout from your account?" data-confirm-yes="Yes, logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    <?php else: ?>
                        <li><a class="dropdown-item" href="<?= url('login') ?>"><i class="bi bi-box-arrow-in-right me-2"></i>Login</a></li>
                        <li><a class="dropdown-item" href="<?= url('register') ?>"><i class="bi bi-person-plus me-2"></i>Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <a class="header-action" href="<?= url('cart') ?>">
                <i class="bi bi-bag"></i><span class="d-none d-xl-inline">Cart</span>
                <span class="cart-badge"><?= (int)$cartCount ?></span>
            </a>
        </div>
    </div>

    <!-- Main navigation -->
    <nav class="navbar navbar-expand-lg main-nav border-top p-0">
        <div class="container">
            <button class="navbar-toggler border-0 my-2" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-3"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= url('') ?>">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('shop') ?>">Shop All</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('shop?sort=new') ?>">New Arrivals</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="<?= url('shop') ?>" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">Categories</a>
                        <ul class="dropdown-menu">
                            <?php foreach ($cats as $c): ?>
                                <li><a class="dropdown-item" href="<?= url('category/' . $c['slug']) ?>"><?= e($c['name']) ?></a></li>
                            <?php endforeach; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= url('shop') ?>"><i class="bi bi-grid me-2"></i>All Products</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('track-order') ?>">Track Order</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('contact') ?>">Contact</a></li>
                </ul>
                <!-- Mobile search -->
                <form class="d-md-none my-2 pb-2" action="<?= url('shop') ?>" method="get">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" placeholder="Search products..." value="<?= e($_GET['q'] ?? '') ?>">
                        <button class="btn btn-main px-3" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </nav>
</header>

<main>
    <div class="container mt-3">
        <?php show_flashes(); ?>
    </div>
