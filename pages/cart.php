<?php
/**
 * CLEAN&FAIRCOS - CART PAGE  (/cart)
 * =====================================================
 * GET  -> cart table dikhata hai
 * POST -> action=add (product pages se) | update | remove
 *
 * IMPORTANT (security): prices/stock HAMESHA database se fresh
 * read hoti hain (cart_items() helper) - browser koi price nahi
 * bhejta, is liye tampering possible hi nahi.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $pid    = (int)($_POST['product_id'] ?? 0);
    $qty    = (int)($_POST['qty'] ?? 1);

    if ($action === 'add' && $pid > 0) {
        $st = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
        $st->execute([$pid]);
        $prod = $st->fetch();
        if ($prod && (int)$prod['stock'] > 0) {
            $qty = max(1, min($qty, (int)$prod['stock']));
            $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;
            $_SESSION['cart'][$pid] = min($_SESSION['cart'][$pid], (int)$prod['stock']);
            flash('success', '"' . $prod['name'] . '" added to cart.');
        } else {
            flash('error', 'Product unavailable hai ya out of stock hai.');
        }
        redirect('cart');
    }

    if ($action === 'update' && $pid > 0) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $st = db()->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
            $st->execute([$pid]);
            $row = $st->fetch();
            $qty = $row ? min($qty, max(1, (int)$row['stock'])) : 1;
            $_SESSION['cart'][$pid] = $qty;
        }
        redirect('cart');
    }

    if ($action === 'remove' && $pid > 0) {
        unset($_SESSION['cart'][$pid]);
        flash('info', 'Item removed from cart.');
        redirect('cart');
    }

    redirect('cart');
}

/* ---------------- GET: cart render ---------------- */
$items    = cart_items();
$subtotal = cart_subtotal();
$shipping = shipping_fee($subtotal);
$freeMin  = (float)setting('free_shipping_min', '2500');

$pageTitle = 'Shopping Cart - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Review your shopping cart before checkout.';

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">Shopping Cart</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <h1 class="section-title mb-4" style="font-size: 26px;">Shopping Cart</h1>

    <?php if (!$items): ?>
        <div class="text-center py-5">
            <i class="bi bi-bag-x" style="font-size: 64px; color: var(--nura-primary);"></i>
            <h4 class="mt-3">Your cart is empty</h4>
            <p class="text-muted">Kuch pyaari cheezein add kar lein!</p>
            <a class="btn btn-main mt-2" href="<?= url('shop') ?>">Start Shopping</a>
        </div>
    <?php else: ?>
        <?php if ($subtotal < $freeMin): ?>
            <div class="alert alert-info">
                <i class="bi bi-truck me-2"></i>Aur sirf <strong><?= money($freeMin - $subtotal) ?></strong>
                aur add karein aur <strong>FREE shipping</strong> hasil karein!
            </div>
        <?php else: ?>
            <div class="free-ship-note mb-3"><i class="bi bi-check-circle me-1"></i> Congratulations! Aapki order par FREE shipping hai.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table cart-table align-middle bg-white border rounded-3">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th style="width: 130px;">Quantity</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                                            <div>
                                                <a href="<?= url('product/' . $item['slug']) ?>" class="fw-semibold" style="color: var(--nura-dark);"><?= e($item['name']) ?></a>
                                                <div class="small text-muted"><?= e($item['cat_name'] ?? '') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= money(effective_price($item)) ?></td>
                                    <td>
                                        <form action="<?= url('cart') ?>" method="post" id="cartForm<?= (int)$item['id'] ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                            <div class="qty-box">
                                                <button type="button" data-qty-target="q<?= (int)$item['id'] ?>" data-step="-">&minus;</button>
                                                <input type="number" id="q<?= (int)$item['id'] ?>" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="<?= (int)$item['stock'] ?>" onchange="document.getElementById('cartForm<?= (int)$item['id'] ?>').submit()">
                                                <button type="button" data-qty-target="q<?= (int)$item['id'] ?>" data-step="+">+</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="fw-bold" style="color: var(--nura-primary);"><?= money($item['line_total']) ?></td>
                                    <td>
                                        <form action="<?= url('cart') ?>" method="post" data-confirm-ignore>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger border-0" type="submit" title="Remove"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="summary-card">
                    <h5 class="mb-3">Order Summary</h5>
                    <div class="row-line"><span>Subtotal (<?= cart_count() ?> items)</span><span><?= money($subtotal) ?></span></div>
                    <div class="row-line"><span>Shipping</span><span><?= $shipping > 0 ? money($shipping) : 'FREE' ?></span></div>
                    <div class="row-line total"><span>Total</span><span><?= money($subtotal + $shipping) ?></span></div>
                    <a class="btn btn-main w-100 mt-3" href="<?= url('checkout') ?>">Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i></a>
                    <a class="btn btn-outline-main w-100 mt-2" href="<?= url('shop') ?>">Continue Shopping</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
