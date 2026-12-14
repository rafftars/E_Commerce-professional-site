<?php
/**
 * CLEAN&FAIRCOS - ORDER RECEIPT + PAYMENT SLIP UPLOAD  (/receipt/{orderNo})
 * =====================================================
 * Order ki poori detail + payment receipt upload form.
 *
 * ACCESS CONTROL (important):
 *   - order ka OWNER (logged-in user)
 *   - ya ADMIN
 *   - ya wahi visitor jisne ABHI order place kiya (session last_order_no)
 * Baqi sab ko 404 - kisi aur ki order kabhi nahi dikhti.
 *
 * POST -> receipt image upload (sirf bank_transfer + pending/rejected):
 *   - sirf jpg/png/webp/gif, max 3MB (save_receipt_file() checks)
 *   - file uploads/receipts/ me PHP GUARD-FILE banti hai (direct URL
 *     par kabhi nahi khulti - sirf /?page=payment-receipt route se)
 *   - payment_status -> 'submitted' (admin panel me verify hoga)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$orderNo = trim((string)($_GET['orderNo'] ?? ''));

$st = db()->prepare('SELECT * FROM orders WHERE order_no = ? LIMIT 1');
$st->execute([$orderNo]);
$order = $st->fetch();

$admin = current_admin();
$user  = current_user();
$allowed = $order && (
    ($admin !== null)
    || ($user && (int)$order['user_id'] === (int)$user['id'])
    || (isset($_SESSION['last_order_no']) && $_SESSION['last_order_no'] === $orderNo)
);
if (!$allowed) {
    http_response_code(404);
    include ROOT_PATH . '/pages/404.php';
    return;
}

/* ================= POST: RECEIPT UPLOAD ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $canUpload = $order['payment_method'] === 'bank_transfer'
                 && in_array($order['payment_status'], ['pending', 'rejected'], true);

    if (!$canUpload) {
        flash('error', 'Receipt abhi upload ki zaroorat nahi (payment status: ' . $order['payment_status'] . ').');
        redirect('receipt/' . $orderNo);
    }

    $uploadErrors = [];
    $newPath = save_receipt_file('receipt', $uploadErrors);

    if ($newPath === null) {
        flash('error', $uploadErrors ? implode(' ', $uploadErrors) : 'Please select a receipt image (JPG/PNG/WEBP, max 3MB).');
        redirect('receipt/' . $orderNo);
    }

    /* purani receipt hatao (rejected case me dobara upload) */
    delete_upload($order['receipt_image']);

    $st = db()->prepare("UPDATE orders SET receipt_image = ?, payment_status = 'submitted' WHERE id = ?");
    $st->execute([$newPath, (int)$order['id']]);

    flash('success', 'Receipt submitted! Admin verification ke baad order confirm ho jayegi.');
    redirect('receipt/' . $orderNo);
}

/* ================= GET: RENDER ================= */
$items = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([(int)$order['id']]);
$items = $items->fetchAll();

$canUpload = $order['payment_method'] === 'bank_transfer'
             && in_array($order['payment_status'], ['pending', 'rejected'], true);

$pageTitle = 'Order ' . $order['order_no'] . ' - ' . setting('site_name', 'Clean&FairCos');
$noIndex   = true;

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">Order <?= e($order['order_no']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h1 class="section-title" style="font-size: 24px;">Order <?= e($order['order_no']) ?></h1>
                        <div class="small text-muted">Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                    </div>
                    <div class="text-end">
                        <span class="status-badge status-<?= e($order['order_status']) ?>"><?= e(ucfirst($order['order_status'])) ?></span>
                        <div class="mt-2 small">Payment:
                            <span class="status-badge status-<?= e($order['payment_status']) ?>"><?= e(ucfirst($order['payment_status'])) ?></span>
                        </div>
                    </div>
                </div>

                <table class="table">
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?= e($it['product_name']) ?> x <?= (int)$it['qty'] ?></td>
                                <td class="text-end"><?= money((float)$it['price'] * (int)$it['qty']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr><td>Subtotal</td><td class="text-end"><?= money((float)$order['subtotal']) ?></td></tr>
                        <tr><td>Shipping</td><td class="text-end"><?= (float)$order['shipping'] > 0 ? money((float)$order['shipping']) : 'FREE' ?></td></tr>
                        <tr class="fw-bold fs-5"><td>Total</td><td class="text-end" style="color: var(--nura-primary);"><?= money((float)$order['total']) ?></td></tr>
                    </tbody>
                </table>

                <hr>
                <div class="row small text-muted">
                    <div class="col-md-6">
                        <strong class="text-dark">Delivery Address</strong><br>
                        <?= e($order['name']) ?><br><?= e($order['address']) ?><br><?= e($order['city']) ?><br><?= e($order['phone']) ?>
                    </div>
                    <div class="col-md-6">
                        <strong class="text-dark">Payment Method</strong><br>
                        <?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Bank Transfer / Easypaisa' ?>
                        <?php if ($order['notes']): ?><div class="mt-2"><strong class="text-dark">Notes:</strong><br><?= e($order['notes']) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                <div class="card-panel">
                    <h5 class="mb-3"><i class="bi bi-receipt me-2"></i>Payment Receipt</h5>

                    <?php if ($order['receipt_image']): ?>
                        <img class="img-fluid rounded-3 border mb-3" src="<?= url('payment-receipt/' . $order['id']) ?>" alt="Payment receipt" style="max-height: 380px;">
                        <?php if ($order['payment_status'] === 'submitted'): ?>
                            <div class="alert alert-info small mb-0"><i class="bi bi-hourglass-split me-1"></i>Receipt admin verification ke under hai.</div>
                        <?php elseif ($order['payment_status'] === 'approved'): ?>
                            <div class="alert alert-success small mb-0"><i class="bi bi-check2-circle me-1"></i>Payment verified - shukriya!</div>
                        <?php elseif ($order['payment_status'] === 'rejected'): ?>
                            <div class="alert alert-danger small mb-3"><i class="bi bi-x-circle me-1"></i>Receipt reject hui - sahi receipt dobara upload karein.</div>
                            <form action="<?= url('receipt/' . $orderNo) ?>" method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="file" name="receipt" class="form-control" accept="image/*" required>
                                <button class="btn btn-main w-100 mt-2" type="submit" data-confirm="Re-upload payment receipt?" data-confirm-yes="Yes, upload"><i class="bi bi-cloud-arrow-up me-1"></i> Re-upload Receipt</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($canUpload): ?>
                        <div class="desc-box small mb-3" style="background: var(--nura-primary-soft);"><?= e(setting('bank_details')) ?></div>
                        <div class="alert alert-warning small">Payment amount: <strong><?= money((float)$order['total']) ?></strong></div>
                        <form action="<?= url('receipt/' . $orderNo) ?>" method="post" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <label class="form-label">Upload Receipt Image *</label>
                            <input type="file" name="receipt" class="form-control" accept="image/*" required>
                            <div class="form-text">JPG, PNG ya WEBP - max 3MB. Transfer screenshot/ref slip upload karein.</div>
                            <button class="btn btn-main w-100 mt-3" type="submit" data-confirm="Submit payment receipt for verification?" data-confirm-yes="Yes, submit"><i class="bi bi-cloud-arrow-up me-1"></i> Submit Receipt</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="card-panel text-center">
                    <i class="bi bi-cash-stack" style="font-size: 42px; color: var(--nura-success);"></i>
                    <h5 class="mt-3">Cash on Delivery</h5>
                    <p class="small text-muted mb-0">Parcel milne par <strong><?= money((float)$order['total']) ?></strong> pay karein.</p>
                </div>
            <?php endif; ?>

            <div class="card-panel mt-3 text-center">
                <a class="btn btn-outline-main w-100" href="<?= url('track-order') ?>"><i class="bi bi-truck me-1"></i>Track This Order</a>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
