<?php
/**
 * CLEAN&FAIRCOS - ABOUT PAGE  (/about)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$pageTitle = 'About Us - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Learn about Clean&FairCos - our story, our promise of 100% original Korean-inspired beauty products and our delivery promise across Pakistan.';

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">About Us</li>
            </ol>
        </nav>
    </div>
</div>

<section class="section-pad pt-4">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <img class="rounded-4 w-100" style="max-height: 380px; object-fit: cover;" src="<?= asset('images/banners/banner-2.jpg') ?>" alt="Clean&FairCos story">
            </div>
            <div class="col-lg-6">
                <div class="section-eyebrow">Our Story</div>
                <h1 class="section-title mb-3">Beauty That Begins With Nature</h1>
                <p class="text-muted">
                    <?= e(setting('site_name', 'Clean&FairCos')) ?> ki shuruaat ek simple idea se hui: Pakistani aurat ko
                    premium, Korean-inspired skincare sab se saste aur asaan tareeqe se milna chahiye.
                </p>
                <p class="text-muted">
                    Hum rice extract, vitamin C aur plant-based ingredients wali formulas select karte hain -
                    har product 100% original, skin-friendly aur cruelty-free hai. Lahore se Karachi tak,
                    hamari delivery har city me pahunchti hai - cash on delivery ke saath.
                </p>
                <div class="d-flex gap-4 mt-4">
                    <div><h3 style="color: var(--nura-primary);" class="fw-bold">15K+</h3><span class="text-muted small">Happy Customers</span></div>
                    <div><h3 style="color: var(--nura-primary);" class="fw-bold">24+</h3><span class="text-muted small">Cities Served</span></div>
                    <div><h3 style="color: var(--nura-primary);" class="fw-bold">100%</h3><span class="text-muted small">Original Products</span></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-5">
            <div class="col-md-4">
                <div class="card-panel h-100">
                    <i class="bi bi-shield-check" style="font-size: 34px; color: var(--nura-primary);"></i>
                    <h5 class="mt-3">Originality Promise</h5>
                    <p class="text-muted small mb-0">Har product verified supplier se. Na copy, na expired stock - bilkul bharosemand.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-panel h-100">
                    <i class="bi bi-truck" style="font-size: 34px; color: var(--nura-primary);"></i>
                    <h5 class="mt-3">Fast Nationwide Delivery</h5>
                    <p class="text-muted small mb-0">2-4 working days me delivery har city me, cash on delivery option ke saath.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-panel h-100">
                    <i class="bi bi-chat-heart" style="font-size: 34px; color: var(--nura-primary);"></i>
                    <h5 class="mt-3">Real Customer Care</h5>
                    <p class="text-muted small mb-0">WhatsApp, phone ya email - hamari team aapki skincare routine me madam karti hai.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
