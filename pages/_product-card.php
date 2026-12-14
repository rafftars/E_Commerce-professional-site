<?php
/**
 * CLEAN&FAIRCOS - PRODUCT CARD PARTIAL
 * =====================================================
 * Shop grid, home page aur related products - sab jagah use hota hai.
 * Expect: $p = product row (products table JOIN categories).
 * Usage:  foreach ($products as $p) include ROOT_PATH . '/pages/_product-card.php';
 */
if (!defined('NURA')) { http_response_code(403); exit; }
$disc  = discount_percent($p);
$price = effective_price($p);
$oos   = (int)$p['stock'] <= 0;
?>
<div class="col-6 col-md-4 col-lg-3 mb-4">
    <div class="product-card">
        <div class="img-box">
            <?php if ($disc > 0): ?><span class="badge-discount">-<?= $disc ?>%</span><?php endif; ?>
            <?php if ($oos): ?><span class="badge-oos">Out of Stock</span><?php endif; ?>
            <a href="<?= url('product/' . $p['slug']) ?>">
                <img src="<?= e(image_or_default($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            </a>
        </div>
        <div class="body">
            <div class="cat"><?= e($p['cat_name'] ?? '') ?></div>
            <a href="<?= url('product/' . $p['slug']) ?>"><h3 class="name"><?= e($p['name']) ?></h3></a>
            <?php $pRating = product_rating((int)$p['id']); ?>
            <?php if ($pRating['count'] > 0): ?>
                <a class="card-stars" href="<?= url('product/' . $p['slug']) ?>#reviews" title="Rated <?= number_format($pRating['avg'], 1) ?> out of 5">
                    <?= stars_html($pRating['avg']) ?><span>(<?= $pRating['count'] ?>)</span>
                </a>
            <?php else: ?>
                <div class="card-stars card-stars-none"><span>No reviews yet</span></div>
            <?php endif; ?>
            <div class="d-flex align-items-center mb-3">
                <span class="price"><?= money($price) ?></span>
                <?php if ($disc > 0): ?><span class="price-old"><?= money($p['price']) ?></span><?php endif; ?>
            </div>
            <form action="<?= url('cart') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="qty" value="1">
                <button class="btn btn-add-cart" type="submit" <?= $oos ? 'disabled' : '' ?>>
                    <i class="bi bi-bag-plus me-1"></i><?= $oos ? 'Out of Stock' : 'Add to Cart' ?>
                </button>
            </form>
        </div>
    </div>
</div>
