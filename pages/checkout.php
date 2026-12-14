<?php
/**
 * CLEAN&FAIRCOS - CHECKOUT  (/checkout)
 * =====================================================
 * GET  -> billing form + order summary
 * POST -> order place karna:
 *   - Hamesha server-side validation
 *   - Prices DB se recalculate (browser prices NEVER trust)
 *   - Transaction me orders + order_items insert
 *   - Stock decrement
 *   - Order number generate -> order-success par redirect (PRG)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

/* Cart khali -> cart par bhejo */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !cart_items()) {
    flash('info', 'Pehle cart me kuch products add karein.');
    redirect('cart');
}

$user   = current_user();
$cities = setting_cities();
$errors = [];

/* ================= POST: PLACE ORDER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name    = trim((string)($_POST['name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city    = trim((string)($_POST['city'] ?? ''));
    $notes   = trim((string)($_POST['notes'] ?? ''));
    $payment = (string)($_POST['payment_method'] ?? 'cod');

    /* ---- Validation ---- */
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100)          $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))               $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone))              $errors[] = 'Please enter a valid phone number (e.g. 0300-1234567).';
    if (mb_strlen($address) < 8)                                  $errors[] = 'Please enter your complete delivery address.';
    if (!in_array($city, $cities, true))                          $errors[] = 'Please select your city from the list.';
    if (!in_array($payment, ['cod', 'bank_transfer'], true))      $errors[] = 'Please select a payment method.';
    if (mb_strlen($notes) > 500)                                  $errors[] = 'Order notes are too long.';

    $items    = cart_items();
    $subtotal = cart_subtotal();

    if (!$errors && !$items) {
        $errors[] = 'Your cart is empty.';
    }

    if (!$errors) {
        $shipping = shipping_fee($subtotal);
        $total    = $subtotal + $shipping;
        $orderNo  = generate_order_no();
        $now      = date('Y-m-d H:i:s');

        try {
            db()->beginTransaction();

            $st = db()->prepare(
                'INSERT INTO orders (order_no, user_id, name, email, phone, address, city, notes, subtotal, shipping, total, payment_method, payment_status, order_status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $orderNo,
                $user ? (int)$user['id'] : null,
                $name, $email, $phone, $address, $city,
                $notes !== '' ? $notes : null,
                $subtotal, $shipping, $total,
                $payment, 'pending', 'pending', $now,
            ]);
            $orderId = (int)db()->lastInsertId();

            $itemSt = db()->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, qty)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stockSt = db()->prepare('UPDATE products SET stock = ? WHERE id = ?');

            foreach ($items as $item) {
                $itemSt->execute([
                    $orderId,
                    (int)$item['id'],
                    $item['name'],
                    effective_price($item),   // DB price - browser se nahi
                    (int)$item['qty'],
                ]);
                $stockSt->execute([max(0, (int)$item['stock'] - (int)$item['qty']), (int)$item['id']]);
            }

            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            error_log('Checkout failed: ' . $ex->getMessage());
            $errors[] = 'Order place nahi ho saki - technical issue. Dobara try karein.';
        }

        if (!$errors) {
            $_SESSION['cart'] = [];
            $_SESSION['last_order_no'] = $orderNo;   // receipt page access ke liye
            redirect('order-success?order=' . $orderNo);
        }
    }

    flash('error', implode(' ', $errors));
    /* form values wapas (reprefill) */
    $_SESSION['checkout_old'] = compact('name', 'email', 'phone', 'address', 'city', 'notes', 'payment');
    redirect('checkout');
}

/* ================= GET: RENDER ================= */
$old      = $_SESSION['checkout_old'] ?? [];
unset($_SESSION['checkout_old']);

$items    = cart_items();
$subtotal = cart_subtotal();
$shipping = shipping_fee($subtotal);
$total    = $subtotal + $shipping;

$pageTitle = 'Checkout - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Complete your order - cash on delivery or bank transfer.';
$noIndex   = true;

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= url('cart') ?>">Cart</a></li>
                <li class="breadcrumb-item active">Checkout</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <h1 class="section-title mb-4" style="font-size: 26px;">Checkout</h1>

    <?php if (!$items): ?>
        <div class="alert alert-warning">Cart khali hai. <a href="<?= url('shop') ?>">Products dekhein</a>.</div>
    <?php else: ?>
        <form action="<?= url('checkout') ?>" method="post" novalidate data-eq="Placing your order">
            <?= csrf_field() ?>
            <div class="row g-4">
                <!-- Billing details -->
                <div class="col-lg-7">
                    <div class="card-panel">
                        <h5 class="mb-3"><i class="bi bi-geo-alt me-2"></i>Delivery Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input class="form-control" type="text" name="name" required
                                       value="<?= e($old['name'] ?? ($user['name'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email *</label>
                                <input class="form-control" type="email" name="email" required
                                       value="<?= e($old['email'] ?? ($user['email'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input class="form-control" type="tel" name="phone" placeholder="0300-1234567" required
                                       value="<?= e($old['phone'] ?? ($user['phone'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">City *</label>
                                <select class="form-select" name="city" required>
                                    <option value="">Select city</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= e($c) ?>" <?= ($old['city'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Complete Address *</label>
                                <textarea class="form-control" name="address" rows="2" required
                                          placeholder="House, street, area, landmark..."><?= e($old['address'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Order Notes (optional)</label>
                                <textarea class="form-control" name="notes" rows="2"
                                          placeholder="Any special instructions..."><?= e($old['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Payment method -->
                    <div class="card-panel mt-3">
                        <h5 class="mb-3"><i class="bi bi-wallet2 me-2"></i>Payment Method</h5>
                        <label class="d-block border rounded-3 p-3 mb-2 <?= ($old['payment'] ?? 'cod') === 'cod' ? 'border-2 border-danger-subtle bg-light' : '' ?>">
                            <input class="form-check-input me-2" type="radio" name="payment_method" value="cod"
                                   <?= ($old['payment'] ?? 'cod') === 'cod' ? 'checked' : '' ?>>
                            <i class="bi bi-cash-stack me-2 text-success"></i>
                            <strong>Cash on Delivery</strong>
                            <div class="small text-muted ms-4 ms-md-5">Pay cash when you receive your parcel.</div>
                        </label>
                        <label class="d-block border rounded-3 p-3 <?= ($old['payment'] ?? '') === 'bank_transfer' ? 'border-2 border-danger-subtle bg-light' : '' ?>">
                            <input class="form-check-input me-2" type="radio" name="payment_method" value="bank_transfer"
                                   <?= ($old['payment'] ?? '') === 'bank_transfer' ? 'checked' : '' ?>>
                            <i class="bi bi-bank me-2 text-primary"></i>
                            <strong>Bank Transfer / Easypaisa</strong>
                            <div class="small text-muted ms-4 ms-md-5">
                                Transfer kar ke receipt upload karein - admin verify karega.
                                Order place karne ke baad bank details mil jayengi.
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Order summary -->
                <div class="col-lg-5">
                    <div class="summary-card">
                        <h5 class="mb-3">Your Order</h5>
                        <?php foreach ($items as $item): ?>
                            <div class="row-line">
                                <span><?= e($item['name']) ?> <span class="text-muted">x <?= (int)$item['qty'] ?></span></span>
                                <span><?= money($item['line_total']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="row-line"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
                        <div class="row-line"><span>Shipping</span><span><?= $shipping > 0 ? money($shipping) : 'FREE' ?></span></div>
                        <div class="row-line total"><span>Total</span><span><?= money($total) ?></span></div>
                        <button class="btn btn-main w-100 mt-3" type="submit"
                                data-confirm="Place your order for <?= e(money($total)) ?>? Payment method: <?= ($old['payment'] ?? 'cod') === 'bank_transfer' ? 'Bank Transfer / Easypaisa' : 'Cash on Delivery' ?>."
                                data-confirm-yes="Yes, place order">
                            <i class="bi bi-check2-circle me-1"></i> Place Order - <?= money($total) ?>
                        </button>
                        <div class="small text-muted text-center mt-2">
                            <i class="bi bi-shield-lock me-1"></i>Secure checkout - prices verified on server
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
