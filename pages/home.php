<?php
/**
 * CLEAN&FAIRCOS - HOME PAGE  (/)
 * =====================================================
 * BNB style sections:
 *   Hero slider -> Category circles -> New arrivals -> Promo banners
 *   -> Shop by concerns -> Testimonials -> Shop by ingredients -> Newsletter
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$pageTitle = setting('site_name', 'Clean&FairCos') . ' - ' . setting('site_tagline', 'Pure Beauty, Naturally') . ' | Online Shopping Pakistan';
$metaDesc  = 'Shop Korean-inspired skincare, face wash, serums, moisturizers, body and hair care online in Pakistan. Free shipping over Rs. 2,500 and cash on delivery available.';

$featured = db()->query(
    'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.id DESC LIMIT 8'
)->fetchAll();

$newArrivals = db()->query(
    'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.created_at DESC, p.id DESC LIMIT 8'
)->fetchAll();

$cats    = all_categories();
$concerns = [
    'acne'           => ['bi-droplet-half', 'Acne & Pimples'],
    'brightening'    => ['bi-sun', 'Brightening'],
    'hydration'      => ['bi-moisture', 'Hydration'],
    'anti-aging'     => ['bi-clock-history', 'Anti-Aging'],
    'sun-protection' => ['bi-brightness-high', 'Sun Protection'],
    'hair-fall'      => ['bi-flower2', 'Hair Fall'],
    'dryness'        => ['bi-bucket', 'Dryness'],
];
$ingredients = [
    ['Rice Extract', 'bi-grain', 'shop?q=rice'],
    ['Vitamin C', 'bi-brightness-alt-fill', 'shop?q=vitamin c'],
    ['Niacinamide', 'bi-droplet-fill', 'shop?q=niacinamide'],
    ['Hyaluronic Acid', 'bi-water', 'shop?q=hyaluronic'],
    ['Aloe Vera', 'bi-flower1', 'shop?q=aloe'],
    ['Shea Butter', 'bi-basket2-fill', 'shop?q=shea'],
];

include ROOT_PATH . '/includes/header.php';
?>

<!-- ===== 1) HERO SLIDER (admin > Banners se manage hota hai) ===== -->
<section>
    <div id="heroSlider" class="carousel slide hero-carousel" data-bs-ride="carousel">
        <div class="carousel-inner">
            <?php $heroBanners = hero_banners(); ?>
            <?php if (!$heroBanners): ?>
                <div class="carousel-item active">
                    <img src="<?= asset('images/banners/banner-1.jpg') ?>" alt="<?= e(setting('site_name', 'Clean&FairCos')) ?>">
                    <div class="hero-caption">
                        <div class="inner">
                            <h2><?= e(setting('site_name', 'Clean&FairCos')) ?></h2>
                            <p><?= e(setting('site_tagline', 'Pure Beauty, Naturally')) ?></p>
                            <a class="btn btn-hero" href="<?= url('shop') ?>">Shop Now <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php foreach ($heroBanners as $hi => $b): ?>
                <div class="carousel-item <?= $hi === 0 ? 'active' : '' ?>">
                    <img src="<?= e(banner_image_url($b['image'])) ?>" alt="<?= e(str_replace("\n", ' ', $b['title'])) ?>">
                    <div class="hero-caption">
                        <div class="inner">
                            <h2><?= nl2br(e($b['title'])) ?></h2>
                            <?php if ($b['subtitle']): ?>
                                <p><?= e($b['subtitle']) ?></p>
                            <?php endif; ?>
                            <?php if ($b['button_text']): ?>
                                <a class="btn btn-hero" href="<?= e(banner_link_url($b['button_link'])) ?>">
                                    <?= e($b['button_text']) ?> <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($heroBanners) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroSlider" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroSlider" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
        <?php endif; ?>
    </div>
</section>

<!-- ===== 2) CATEGORY CIRCLES ===== -->
<section class="section-pad pb-2">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Shop By Category</div>
            <h2 class="section-title">Find Your Essentials</h2>
        </div>
        <div class="row g-3 justify-content-center">
            <?php foreach ($cats as $c): ?>
                <div class="col-4 col-md-3 col-lg-2">
                    <a class="cat-circle" href="<?= url('category/' . $c['slug']) ?>">
                        <div class="img-wrap">
                            <img src="<?= e(upload_url($c['image'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
                        </div>
                        <div class="name"><?= e($c['name']) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== 3) NEW ARRIVALS ===== -->
<section class="section-pad pt-4">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Fresh In Store</div>
            <h2 class="section-title">New Arrivals</h2>
            <p class="section-sub">Latest skincare and beauty picks our customers love</p>
        </div>
        <div class="row g-3">
            <?php foreach ($newArrivals as $p) include ROOT_PATH . '/pages/_product-card.php'; ?>
        </div>
        <div class="text-center mt-2">
            <a class="btn btn-outline-main" href="<?= url('shop') ?>">View All Products <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </div>
</section>

<!-- ===== 4) PROMO BANNERS ===== -->
<section class="pb-4">
    <div class="container">
        <div class="row g-3">
            <div class="col-md-6">
                <a class="promo-card" href="<?= url('category/serums') ?>">
                    <img src="<?= asset('images/banners/promo-serums.jpg') ?>" alt="Serum deals">
                    <div class="overlay">
                        <h5>Bestselling Serums</h5>
                        <span>Up to 15% OFF <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-md-6">
                <a class="promo-card" href="<?= url('category/hair-care') ?>">
                    <img src="<?= asset('images/banners/promo-hair.jpg') ?>" alt="Hair care range">
                    <div class="overlay">
                        <h5>Hair Care Range</h5>
                        <span>Rice water repair <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ===== 5) SHOP BY CONCERNS ===== -->
<section class="section-pad" style="background: var(--nura-primary-soft);">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Targeted Care</div>
            <h2 class="section-title">Shop By Concerns</h2>
            <p class="section-sub">Products chosen for your skin's exact needs</p>
        </div>
        <div class="row g-3">
            <?php foreach ($concerns as $slug => [$icon, $label]): ?>
                <div class="col-4 col-md-2">
                    <a class="tile" href="<?= url('shop?concern=' . $slug) ?>">
                        <i class="bi <?= $icon ?>"></i><?= e($label) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== 6) FEATURED PRODUCTS ===== -->
<section class="section-pad">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Customer Favourites</div>
            <h2 class="section-title">Best Sellers</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($featured as $p) include ROOT_PATH . '/pages/_product-card.php'; ?>
        </div>
    </div>
</section>

<!-- ===== 7) TESTIMONIALS ===== -->
<section class="section-pad" style="background: var(--nura-primary-soft);">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Real Customers, Real Results</div>
            <h2 class="section-title">Happy Customers</h2>
        </div>
        <div class="row g-4">
            <?php
            $testi = [
                ['A', 'Ayesha K.', 'Lahore', 'Rice Extract Glow Serum ne meri dull skin 3 hafte me glow kar di. Ab meri poori family use karti hai!', 5],
                ['H', 'Hina R.', 'Karachi', 'Black rice face wash is so gentle. My skin feels clean but never dry. Delivery was also very quick.', 5],
                ['S', 'Sana M.', 'Islamabad', 'Finally a sunscreen with no white cast! Under makeup it disappears completely. Highly recommended.', 4],
            ];
            foreach ($testi as [$init, $name, $city, $text, $stars]): ?>
                <div class="col-md-4">
                    <div class="testi-card">
                        <div class="stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?><i class="bi <?= $s <= $stars ? 'bi-star-fill' : 'bi-star' ?>"></i><?php endfor; ?>
                        </div>
                        <p class="text">"<?= e($text) ?>"</p>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar"><?= $init ?></div>
                            <div>
                                <div class="who"><?= e($name) ?></div>
                                <div class="city"><?= e($city) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== 8) SHOP BY INGREDIENTS ===== -->
<section class="section-pad">
    <div class="container">
        <div class="text-center mb-4">
            <div class="section-eyebrow">Know What You Apply</div>
            <h2 class="section-title">Shop By Ingredients</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($ingredients as [$label, $icon, $href]): ?>
                <div class="col-4 col-md-2">
                    <a class="tile" href="<?= url($href) ?>">
                        <i class="bi <?= $icon ?>"></i><?= e($label) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== 9) NEWSLETTER ===== -->
<section class="pb-5">
    <div class="container">
        <div class="newsletter text-center">
            <h3>Subscribe &amp; Get 5% Discount</h3>
            <p class="mb-4">New arrivals, skincare tips and exclusive deals - straight to your inbox.</p>
            <form action="<?= url('contact') ?>" method="post" class="row justify-content-center g-2" style="max-width: 520px; margin: 0 auto;">
                <?= csrf_field() ?>
                <input type="hidden" name="subject" value="Newsletter Subscription">
                <input type="hidden" name="newsletter" value="1">
                <div class="col-8">
                    <input type="email" name="email" class="form-control" placeholder="Your email address" required>
                </div>
                <div class="col-4">
                    <button class="btn w-100" type="submit">Subscribe</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
