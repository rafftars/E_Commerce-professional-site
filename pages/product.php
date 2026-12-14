<?php
/**
 * CLEAN&FAIRCOS - PRODUCT DETAIL PAGE  (/product/{slug})
 * =====================================================
 * Router slug ko $_GET['slug'] me deta hai. MySQL se product
 * dhoondte hain; na mile to PROPER 404 (HTTP status 404) jaisa
 * requirement hai. Price HAMESHA database se aati hai - URL
 * parameters par kabhi trust nahi (security).
 *
 * REVIEWS & RATINGS:
 *   - Logged-in customer star rating + review submit kar sakta hai
 *   - Verified purchase badge automatic (order history check)
 *   - Admin panel se fake reviews add / approve / delete hote hain
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$slug = trim((string)($_GET['slug'] ?? ''));

$st = db()->prepare(
    'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.is_active = 1 LIMIT 1'
);
$st->execute([$slug]);
$product = $st->fetch();

if (!$product) {
    http_response_code(404);
    include ROOT_PATH . '/pages/404.php';
    return;
}

ensure_reviews_table();

/* ================= POST: REVIEW SUBMIT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    $user = current_user();
    if (!$user) {
        flash('error', 'Review dene ke liye pehle login karein.');
        redirect('login');
    }

    $rating  = (int)($_POST['rating'] ?? 0);
    $title   = trim((string)($_POST['title'] ?? ''));
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($rating < 1 || $rating > 5) {
        flash('error', 'Please select a star rating (1 to 5).');
        redirect('product/' . $slug);
    }
    if (mb_strlen($comment) < 10) {
        flash('error', 'Review thora detail me likhein (kam az kam 10 characters).');
        redirect('product/' . $slug);
    }

    $comment = mb_substr($comment, 0, 1500);
    $title   = mb_substr($title, 0, 120);
    $verified = is_verified_purchase((int)$user['id'], (int)$product['id']) ? 1 : 0;

    /* Same user + same product = purana review UPDATE hota hai (duplicate nahi) */
    $st = db()->prepare('SELECT id FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1');
    $st->execute([(int)$product['id'], (int)$user['id']]);
    $old = $st->fetch();

    if ($old) {
        $st = db()->prepare(
            "UPDATE reviews SET rating = ?, title = ?, comment = ?, is_verified = ?, status = 'approved', created_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $st->execute([$rating, $title, $comment, $verified, (int)$old['id']]);
        flash('success', 'Your review has been updated. Shukriya!');
    } else {
        $st = db()->prepare(
            "INSERT INTO reviews (product_id, user_id, reviewer_name, email, rating, title, comment, source, is_verified, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'customer', ?, 'approved')"
        );
        $st->execute([
            (int)$product['id'], (int)$user['id'], $user['name'], $user['email'],
            $rating, $title, $comment, $verified
        ]);
        flash('success', 'Review submitted successfully! Shukriya for sharing your experience.');
    }

    redirect('product/' . $slug . '#reviews');
}

$disc  = discount_percent($product);
$price = effective_price($product);
$oos   = (int)$product['stock'] <= 0;
$low   = !$oos && (int)$product['stock'] <= 5;

/* ---- Related products (same category) ----
   Note: ORDER BY RAND() sirf MySQL hai - portable tareeqa:
   8 products DB se, phir PHP me shuffle kar ke 4. */
$st = db()->prepare(
    'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.category_id = ? AND p.id != ?
     ORDER BY p.id DESC LIMIT 8'
);
$st->execute([(int)$product['category_id'], (int)$product['id']]);
$related = $st->fetchAll();
shuffle($related);
$related = array_slice($related, 0, 4);

/* ---- Reviews data ---- */
$reviews    = product_reviews((int)$product['id']);
$rating     = product_rating((int)$product['id']);
$dist       = review_distribution((int)$product['id']);
$viewer     = current_user();
$myReview   = null;
$hasPurchased = false;
if ($viewer) {
    $hasPurchased = is_verified_purchase((int)$viewer['id'], (int)$product['id']);
    $st = db()->prepare('SELECT * FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1');
    $st->execute([(int)$product['id'], (int)$viewer['id']]);
    $myReview = $st->fetch() ?: null;
}

/* ---- SEO: unique title + description + Product structured data ---- */
$pageTitle = $product['name'] . ' - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = mb_substr(trim((string)$product['short_desc']), 0, 155);
$canonical = full_url(url('product/' . $product['slug']));
$ogType    = 'product';
$ogImage   = full_url(image_or_default($product['image']));

$jsonLd = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $product['name'],
    'image'       => full_url(upload_url($product['image'])),
    'description' => $product['short_desc'],
    'sku'         => 'NS-' . $product['id'],
    'brand'       => ['@type' => 'Brand', 'name' => setting('site_name', 'Clean&FairCos')],
    'offers'      => [
        '@type'         => 'Offer',
        'url'           => $canonical,
        'priceCurrency' => 'PKR',
        'price'         => number_format($price, 2, '.', ''),
        'availability'  => $oos ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
    ],
];
if ($rating['count'] > 0) {
    $jsonLd['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => number_format($rating['avg'], 1, '.', ''),
        'reviewCount' => $rating['count'],
    ];
    $jsonLd['review'] = array_map(function ($rv) {
        return [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $rv['reviewer_name']],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$rv['rating']],
            'reviewBody' => $rv['comment'],
        ];
    }, array_slice($reviews, 0, 3));
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= url('shop') ?>">Shop</a></li>
                <?php if ($product['cat_slug']): ?>
                    <li class="breadcrumb-item"><a href="<?= url('category/' . $product['cat_slug']) ?>"><?= e($product['cat_name']) ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4 product-detail">
    <div class="row g-4">
        <!-- Gallery -->
        <div class="col-lg-6">
            <div class="main-img">
                <img src="<?= e(image_or_default($product['image'])) ?>" alt="<?= e($product['name']) ?>">
            </div>
        </div>

        <!-- Info -->
        <div class="col-lg-6">
            <div class="ps-lg-3">
                <div class="section-eyebrow mb-1"><?= e($product['cat_name'] ?? '') ?></div>
                <h1 class="section-title" style="font-size: 28px;"><?= e($product['name']) ?></h1>

                <div class="d-flex align-items-center gap-2 my-3">
                    <span class="pd-price"><?= money($price) ?></span>
                    <?php if ($disc > 0): ?>
                        <span class="pd-price-old"><?= money($product['price']) ?></span>
                        <span class="badge-discount" style="position: static;">-<?= $disc ?>%</span>
                    <?php endif; ?>
                </div>

                <?php if ($rating['count'] > 0): ?>
                    <a class="pd-rating mb-3" href="#reviews">
                        <?= stars_html($rating['avg']) ?>
                        <strong><?= number_format($rating['avg'], 1) ?></strong>
                        <span>(<?= $rating['count'] ?> review<?= $rating['count'] === 1 ? '' : 's' ?>)</span>
                    </a>
                <?php else: ?>
                    <div class="pd-rating mb-3"><span class="text-muted small">Be the first to review this product</span></div>
                <?php endif; ?>

                <div class="mb-3">
                    <?php if ($oos): ?>
                        <span class="stock-out"><i class="bi bi-x-circle me-1"></i>Out of Stock</span>
                    <?php elseif ($low): ?>
                        <span class="stock-low"><i class="bi bi-exclamation-circle me-1"></i>Hurry - only <?= (int)$product['stock'] ?> left!</span>
                    <?php else: ?>
                        <span class="stock-in"><i class="bi bi-check-circle me-1"></i>In Stock (<?= (int)$product['stock'] ?> available)</span>
                    <?php endif; ?>
                </div>

                <p class="text-muted"><?= e($product['short_desc']) ?></p>

                <?php if (!$oos): ?>
                    <form action="<?= url('cart') ?>" method="post" class="d-flex flex-wrap align-items-center gap-3 my-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <div class="qty-box">
                            <button type="button" data-qty-target="pdQty" data-step="-">&minus;</button>
                            <input type="number" id="pdQty" name="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>">
                            <button type="button" data-qty-target="pdQty" data-step="+">+</button>
                        </div>
                        <button type="submit" class="btn btn-main"><i class="bi bi-bag-plus me-2"></i>Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-main" disabled style="background:#d9cdd4;"><i class="bi bi-bag-plus me-2"></i>Out of Stock</button>
                <?php endif; ?>

                <div class="pd-meta mt-3">
                    <div class="mb-1"><i class="bi bi-truck me-2"></i>Cash on Delivery all over Pakistan</div>
                    <div class="mb-1"><i class="bi bi-box-seam me-2"></i>Free shipping on orders over <?= money((float)setting('free_shipping_min', '2500')) ?></div>
                    <div><i class="bi bi-shield-check me-2"></i>100% original products guaranteed</div>
                </div>

                <?php if ($product['concern']): ?>
                    <div class="mt-3 pd-meta">Concern:
                        <a href="<?= url('shop?concern=' . urlencode($product['concern'])) ?>" class="fw-semibold"><?= e(str_replace('-', ' ', $product['concern'])) ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Description -->
    <div class="row mt-5">
        <div class="col-12">
            <h4 class="mb-3">Product Description</h4>
            <div class="desc-box"><?= e($product['description']) ?></div>
        </div>
    </div>

    <!-- ================= REVIEWS & RATINGS ================= -->
    <div class="row mt-5" id="reviews">
        <div class="col-12">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <h4 class="mb-0">Customer Reviews &amp; Ratings</h4>
                <?php if ($viewer && !$myReview): ?>
                    <a class="btn btn-outline-main btn-sm" href="#review-form"><i class="bi bi-pencil-square me-1"></i>Write a Review</a>
                <?php endif; ?>
            </div>

            <?php if ($rating['count'] > 0): ?>
                <div class="review-summary">
                    <div class="rs-left">
                        <div class="rs-avg"><?= number_format($rating['avg'], 1) ?></div>
                        <?= stars_html($rating['avg'], 'stars-lg') ?>
                        <div class="rs-count"><?= $rating['count'] ?> review<?= $rating['count'] === 1 ? '' : 's' ?></div>
                    </div>
                    <div class="rs-bars">
                        <?php foreach ($dist as $star => $cnt): ?>
                            <?php $pct = $rating['count'] > 0 ? (int)round($cnt / $rating['count'] * 100) : 0; ?>
                            <div class="rs-bar-row">
                                <span class="rs-bar-star"><?= $star ?> <i class="bi bi-star-fill"></i></span>
                                <div class="rs-bar-track"><div class="rs-bar-fill" style="width: <?= $pct ?>%"></div></div>
                                <span class="rs-bar-n"><?= $cnt ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Review list -->
            <div class="review-list">
                <?php foreach ($reviews as $rv): ?>
                    <div class="review-item">
                        <div class="rv-avatar"><?= e(mb_strtoupper(mb_substr($rv['reviewer_name'], 0, 1))) ?></div>
                        <div class="rv-body">
                            <div class="rv-head">
                                <span class="rv-name"><?= e($rv['reviewer_name']) ?></span>
                                <?php if ((int)$rv['is_verified'] === 1): ?>
                                    <span class="rv-verified"><i class="bi bi-patch-check-fill"></i> Verified Purchase</span>
                                <?php endif; ?>
                                <?php if ($rv['source'] === 'admin'): ?>
                                    <span class="rv-admin">Featured</span>
                                <?php endif; ?>
                                <span class="rv-date"><?= date('M d, Y', strtotime($rv['created_at'])) ?></span>
                            </div>
                            <?= stars_html((float)$rv['rating']) ?>
                            <?php if ($rv['title']): ?>
                                <div class="rv-title"><?= e($rv['title']) ?></div>
                            <?php endif; ?>
                            <p class="rv-text"><?= e($rv['comment']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$reviews): ?>
                    <div class="text-center text-muted py-4 review-empty">
                        <i class="bi bi-chat-square-heart fs-2 d-block mb-2"></i>
                        Abhi koi review nahi - pehla review aap likhein!
                    </div>
                <?php endif; ?>
            </div>

            <!-- Review form (sirf logged-in customers) -->
            <?php if ($viewer): ?>
                <div class="review-form-card" id="review-form">
                    <h5 class="mb-1"><?= $myReview ? 'Update Your Review' : 'Write a Review' ?></h5>
                    <?php if ($hasPurchased): ?>
                        <div class="rv-verified mb-2"><i class="bi bi-patch-check-fill"></i> Aap ne ye product order kiya hai - aap ka review "Verified Purchase" badge ke saath dikhega.</div>
                    <?php endif; ?>
                    <form action="<?= url('product/' . $product['slug']) ?>" method="post" data-eq="Posting your review">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_review">

                        <div class="mb-3">
                            <label class="form-label d-block">Your Rating *</label>
                            <div class="star-input" id="starInput">
                                <?php $pre = $myReview ? (int)$myReview['rating'] : 5; ?>
                                <?php for ($sv = 5; $sv >= 1; $sv--): ?>
                                    <label title="<?= $sv ?> star<?= $sv > 1 ? 's' : '' ?>">
                                        <input type="radio" name="rating" value="<?= $sv ?>" <?= $pre === $sv ? 'checked' : '' ?>>
                                        <i class="bi <?= $pre >= $sv ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                    </label>
                                <?php endfor; ?>
                                <span class="star-value ms-2"><?= $pre ?>/5</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Review Title <span class="text-muted small">(optional)</span></label>
                            <input type="text" class="form-control" name="title" maxlength="120"
                                   placeholder="e.g. Best serum I have ever used" value="<?= e($myReview['title'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Your Review *</label>
                            <textarea class="form-control" name="comment" rows="4" required
                                      placeholder="Product ka apna experience share karein - kaisa laga, results kaise rahe..."><?= e($myReview['comment'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-main">
                            <i class="bi bi-star me-1"></i><?= $myReview ? 'Update Review' : 'Submit Review' ?>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="review-login-box">
                    <i class="bi bi-person-lock fs-4 d-block mb-2"></i>
                    Review dene ke liye apne account me login karein.
                    <div class="mt-3">
                        <a class="btn btn-main btn-sm" href="<?= url('login') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Login to Review</a>
                        <a class="btn btn-outline-main btn-sm ms-2" href="<?= url('register') ?>">Create Account</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Related -->
    <?php if ($related): ?>
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="mb-3">You May Also Like</h4>
            </div>
            <?php foreach ($related as $p) include ROOT_PATH . '/pages/_product-card.php'; ?>
        </div>
    <?php endif; ?>
</div>

<script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<script>
/* star rating picker - radio change par stars fill hoti hain */
(function () {
    var box = document.getElementById('starInput');
    if (!box) return;
    var radios = box.querySelectorAll('input[type=radio]');
    var icons  = box.querySelectorAll('label i');
    var valEl  = box.querySelector('.star-value');
    /* DOM me labels 5..1 order me hain - is liye index ulta map hota hai */
    function paint(v) {
        icons.forEach(function (ic, idx) {
            var starNo = 5 - idx;
            ic.className = 'bi ' + (starNo <= v ? 'bi-star-fill' : 'bi-star');
        });
        if (valEl) valEl.textContent = v + '/5';
    }
    radios.forEach(function (r) {
        r.addEventListener('change', function () { paint(parseInt(r.value, 10)); });
    });
    paint(box.querySelector('input:checked') ? parseInt(box.querySelector('input:checked').value, 10) : 5);
})();
</script>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
