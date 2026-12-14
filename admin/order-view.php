<?php
/**
 * CLEAN&FAIRCOS - ADMIN ORDER DETAIL  (/admin/orders/{id})
 * =====================================================
 * GET  -> full order: items, customer, totals, receipt preview
 * POST -> action=status (order status update)
 *         action=payment_approve | payment_reject (slip verification)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'orders';
$orderId = (int)($_GET['id'] ?? 0);

$st = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$st->execute([$orderId]);
$order = $st->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('admin/orders');
}

/* ================= POST: STATUS / PAYMENT UPDATES ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'status') {
        $new = (string)($_POST['order_status'] ?? '');
        if (in_array($new, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
            $st = db()->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
            $st->execute([$new, $orderId]);
            flash('success', 'Order status updated to "' . $new . '".');
        }
        redirect('admin/orders/' . $orderId);
    }

    if ($action === 'payment_approve' || $action === 'payment_reject') {
        $new = $action === 'payment_approve' ? 'approved' : 'rejected';
        $st = db()->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
        $st->execute([$new, $orderId]);
        /* payment approve ho to pending order auto-confirm */
        if ($new === 'approved' && $order['order_status'] === 'pending') {
            $st = db()->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ?");
            $st->execute([$orderId]);
        }
        flash('success', 'Payment ' . $new . '.');
        redirect('admin/orders/' . $orderId);
    }
}

/* ================= GET: RENDER ================= */
$st = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$st->execute([$orderId]);
$items = $st->fetchAll();

$pageTitle = 'Order ' . $order['order_no'];
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="admin-title mb-0">Order <?= e($order['order_no']) ?></h1>
    <a class="btn btn-outline-secondary" href="<?= url('admin/orders') ?>"><i class="bi bi-arrow-left me-1"></i> All Orders</a>
</div>

<div class="row g-4">
    <!-- Left: items + customer -->
    <div class="col-lg-8">
        <div class="card-panel mb-4">
            <h5 class="mb-3">Items</h5>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-end">Line Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($it['product_name']) ?></td>
                                <td><?= money((float)$it['price']) ?></td>
                                <td><?= (int)$it['qty'] ?></td>
                                <td class="text-end"><?= money((float)$it['price'] * (int)$it['qty']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr><td colspan="3">Subtotal</td><td class="text-end"><?= money((float)$order['subtotal']) ?></td></tr>
                        <tr><td colspan="3">Shipping</td><td class="text-end"><?= (float)$order['shipping'] > 0 ? money((float)$order['shipping']) : 'FREE' ?></td></tr>
                        <tr class="fw-bold"><td colspan="3">Total</td><td class="text-end" style="color: var(--adm-primary);"><?= money((float)$order['total']) ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-panel">
            <h5 class="mb-3">Customer &amp; Delivery</h5>
            <div class="row small">
                <div class="col-md-6">
                    <div class="mb-1"><strong>Name:</strong> <?= e($order['name']) ?></div>
                    <div class="mb-1"><strong>Email:</strong> <?= e($order['email']) ?></div>
                    <div class="mb-1"><strong>Phone:</strong> <?= e($order['phone']) ?></div>
                    <div class="mb-1"><strong>User ID:</strong> <?= $order['user_id'] ? '#' . (int)$order['user_id'] : 'Guest' ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-1"><strong>Address:</strong> <?= e($order['address']) ?>, <?= e($order['city']) ?></div>
                    <div class="mb-1"><strong>Notes:</strong> <?= $order['notes'] ? e($order['notes']) : '-' ?></div>
                    <div class="mb-1"><strong>Placed:</strong> <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: actions + payment -->
    <div class="col-lg-4">
        <div class="card-panel mb-4">
            <h5 class="mb-3">Payment Info</h5>
            <div class="mb-3">
                <div>Method: <strong><?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Bank Transfer' ?></strong></div>
                <div>Status: <span class="badge-soft bs-<?= $order['payment_status'] === 'approved' ? 'green' : ($order['payment_status'] === 'submitted' ? 'blue' : ($order['payment_status'] === 'rejected' ? 'red' : 'gray')) ?>"><?= e(ucfirst($order['payment_status'])) ?></span></div>
            </div>

            <?php if ($order['receipt_image']): ?>
                <img class="receipt-preview img-fluid mb-3" src="<?= url('payment-receipt/' . $order['id']) ?>" alt="Payment receipt">
                <?php if ($order['payment_status'] === 'submitted'): ?>
                    <div class="d-grid gap-2">
                        <form action="<?= url('admin/orders/' . $orderId) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="payment_approve">
                            <button class="btn btn-success w-100" type="submit" data-confirm="Approve this payment?"><i class="bi bi-check2-circle me-1"></i> Approve Payment</button>
                        </form>
                        <form action="<?= url('admin/orders/' . $orderId) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="payment_reject">
                            <button class="btn btn-outline-danger w-100" type="submit" data-confirm="Reject this receipt?"><i class="bi bi-x-circle me-1"></i> Reject Receipt</button>
                        </form>
                    </div>
                <?php elseif ($order['payment_status'] === 'approved'): ?>
                    <div class="alert alert-success small mb-0">Payment verified ho chuki hai.</div>
                <?php elseif ($order['payment_status'] === 'rejected'): ?>
                    <div class="alert alert-danger small mb-0">Receipt reject hui - customer dobara upload kar sakta hai.</div>
                <?php endif; ?>
            <?php elseif ($order['payment_method'] === 'bank_transfer'): ?>
                <div class="alert alert-warning small mb-0">Customer ne abhi receipt upload nahi ki.</div>
            <?php else: ?>
                <div class="alert alert-info small mb-0">COD - delivery par cash receive karein, phir payment status approve karein.</div>
            <?php endif; ?>
        </div>

        <div class="card-panel">
            <h5 class="mb-3">Order Status</h5>
            <form action="<?= url('admin/orders/' . $orderId) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <div class="mb-3">
                    <select class="form-select" name="order_status">
                        <?php foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary-adm w-100" type="submit"><i class="bi bi-arrow-repeat me-1"></i> Update Status</button>
            </form>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
