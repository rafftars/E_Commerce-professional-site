<?php
/**
 * CLEAN&FAIRCOS - ORDER SUCCESS  (/order-success?order=NSxxxx-xxxx)
 * =====================================================
 * Order place hone ke baad yahan redirect hota hai.
 * Access check: ya session 'last_order_no' match kare (abhi order
 * kiya), ya logged-in user ka order ho, ya admin ho.
 * Bank transfer ke case me yahan bank details + receipt upload CTA.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$orderNo = trim((string)($_GET['order'] ?? ($_SESSION['last_order_no'] ?? '')));

$st = db()->prepare('SELECT * FROM orders WHERE order_no = ? LIMIT 1');
$st->execute([$orderNo]);
$order = $st->fetch();

/* ---- Access guard ---- */
$admin = current_admin();
$user  = current_user();
$allowed = $order && (
    ($admin !== null)
    || (isset($_SESSION['last_order_no']) && $_SESSION['last_order_no'] === $orderNo)
    || ($user && (int)$order['user_id'] === (int)$user['id'])
);
if (!$allowed) {
    http_response_code(404);
    include ROOT_PATH . '/pages/404.php';
    return;
}

$pageTitle = 'Order Confirmed - ' . setting('site_name', 'Clean&FairCos');
$noIndex   = true;

$items = [];
$st = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$st->execute([(int)$order['id']]);
$items = $st->fetchAll();

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">Order Confirmed</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 72px;"></i>
                <h1 class="section-title mt-3" style="font-size: 30px;">Thank You! Order Confirmed</h1>
                <p class="text-muted">Aapki order <strong><?= e($order['order_no']) ?></strong> successfully place ho gayi hai.
                    Order details aapke email par bhi jati hain.</p>
            </div>

            <?php if ($order['payment_method'] === 'bank_transfer' && $order['payment_status'] !== 'approved'): ?>
                <!-- Bank transfer instructions -->
                <div class="card-panel mb-4" style="border-left: 4px solid var(--nura-primary);">
                    <h5><i class="bi bi-bank me-2"></i>Payment Instructions</h5>
                    <p class="small text-muted">Order confirm karne ke liye payment kar ke receipt upload karein:</p>
                    <div class="desc-box" style="background: var(--nura-primary-soft);"><?= e(setting('bank_details')) ?></div>
                    <div class="alert alert-warning mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Payment amount: <strong><?= money((float)$order['total']) ?></strong> — Receipt upload karne ke liye:
                        <a href="<?= url('receipt/' . $order['order_no']) ?>" class="fw-bold">Upload Payment Receipt</a>
                    </div>
                </div>
            <?php elseif ($order['payment_method'] === 'cod'): ?>
                <div class="alert alert-success">
                    <i class="bi bi-cash-stack me-2"></i>
                    <strong>Cash on Delivery:</strong> <?= money((float)$order['total']) ?> parcel receive karne par pay karein.
                </div>
            <?php else: ?>
                <div class="alert alert-success"><i class="bi bi-check2-circle me-2"></i>Your bank transfer payment has been verified. Shukriya!</div>
            <?php endif; ?>

            <!-- Order summary -->
            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Order Details</h5>
                    <a class="btn btn-sm btn-outline-main" href="<?= url('receipt/' . $order['order_no']) ?>">View Full Receipt</a>
                </div>
                <table class="table mb-0">
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?= e($it['product_name']) ?> x <?= (int)$it['qty'] ?></td>
                                <td class="text-end"><?= money((float)$it['price'] * (int)$it['qty']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr><td>Subtotal</td><td class="text-end"><?= money((float)$order['subtotal']) ?></td></tr>
                        <tr><td>Shipping</td><td class="text-end"><?= (float)$order['shipping'] > 0 ? money((float)$order['shipping']) : 'FREE' ?></td></tr>
                        <tr class="fw-bold"><td>Total</td><td class="text-end" style="color: var(--nura-primary);"><?= money((float)$order['total']) ?></td></tr>
                    </tbody>
                </table>
            </div>

            <div class="text-center mt-4">
                <a class="btn btn-main me-2" href="<?= url('shop') ?>">Continue Shopping</a>
                <a class="btn btn-outline-main" href="<?= url('track-order') ?>">Track Order</a>
            </div>
        </div>
    </div>
</div>

<script>
/* Pink sweet alert celebration - order place hone par */
document.addEventListener('DOMContentLoaded', function () {
    if (window.NuraSwal) {
        NuraSwal.fire({
            icon: 'success',
            title: 'Order Placed Successfully!',
            text: 'Order #<?= e($order['order_no']) ?> - Shukriya! Order details aapke email par bhi jayengi.',
            confirmText: 'Great!',
            timer: 6000
        });
    }
});
</script>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
