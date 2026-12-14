<?php
/**
 * CLEAN&FAIRCOS - TRACK ORDER  (/track-order)
 * =====================================================
 * Order number + phone number dono match hon to order status
 * timeline dikhta hai (privacy: koi bhi kisi ki order nahi dekh sakta).
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$order = null;
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderNo = strtoupper(trim((string)($_POST['order_no'] ?? '')));
    $phone   = trim((string)($_POST['phone'] ?? ''));

    if ($orderNo === '' || $phone === '') {
        flash('error', 'Order number aur phone number dono zaroori hain.');
        redirect('track-order');
    }

    $st = db()->prepare('SELECT * FROM orders WHERE order_no = ? AND phone = ? LIMIT 1');
    $st->execute([$orderNo, $phone]);
    $order = $st->fetch();

    if (!$order) {
        flash('error', 'Koi order nahi mili in details se. Order number aur phone double-check karein.');
        redirect('track-order');
    }
}

$pageTitle = 'Track Your Order - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Track your Clean&FairCos order status using your order number and phone number.';

$steps = ['pending' => 'Order Placed', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">Track Order</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <?php if (!$order): ?>
                <div class="text-center mb-4">
                    <i class="bi bi-truck" style="font-size: 56px; color: var(--nura-primary);"></i>
                    <h1 class="section-title mt-2">Track Your Order</h1>
                    <p class="text-muted">Apna order number aur phone number enter karein.</p>
                </div>
                <form action="<?= url('track-order') ?>" method="post" class="card-panel mx-auto" style="max-width: 480px;">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Order Number *</label>
                        <input class="form-control" type="text" name="order_no" placeholder="NS260711-9F2C" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input class="form-control" type="tel" name="phone" placeholder="0300-1234567" required>
                    </div>
                    <button class="btn btn-main w-100" type="submit"><i class="bi bi-search me-1"></i> Track Order</button>
                </form>
            <?php else: ?>
                <?php
                    $current  = $order['order_status'];
                    $currentIx = array_search($current, array_keys($steps), true);
                    $cancelled = $current === 'cancelled';
                ?>
                <div class="card-panel">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
                        <div>
                            <h1 class="section-title" style="font-size: 24px;">Order <?= e($order['order_no']) ?></h1>
                            <div class="text-muted small">Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge status-<?= e($order['order_status']) ?>"><?= e(ucfirst($order['order_status'])) ?></span>
                            <div class="mt-2 small">Payment:
                                <span class="status-badge status-<?= e($order['payment_status']) ?>"><?= e(ucfirst($order['payment_status'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if ($cancelled): ?>
                        <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>This order has been cancelled. Koi sawal ho to <a href="<?= url('contact') ?>">contact karein</a>.</div>
                    <?php else: ?>
                        <div class="track-steps">
                            <?php $i = 0; foreach ($steps as $key => $label): $i++; $done = $i - 1 <= $currentIx; ?>
                                <div class="track-step <?= $done ? 'done' : '' ?>">
                                    <div class="dot"><i class="bi <?= $done ? 'bi-check' : 'bi-circle' ?>"></i></div>
                                    <?= e($label) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($current === 'delivered'): ?>
                            <div class="alert alert-success mt-3"><i class="bi bi-check-circle me-2"></i>Order deliver ho gayi hai. Aapko shop karne ka shukriya!</div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <table class="table mt-4 mb-0">
                        <tbody>
                            <?php
                            $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
                            $st->execute([(int)$order['id']]);
                            foreach ($st->fetchAll() as $it): ?>
                                <tr>
                                    <td><?= e($it['product_name']) ?> x <?= (int)$it['qty'] ?></td>
                                    <td class="text-end"><?= money((float)$it['price'] * (int)$it['qty']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="fw-bold"><td>Total</td><td class="text-end" style="color: var(--nura-primary);"><?= money((float)$order['total']) ?></td></tr>
                        </tbody>
                    </table>

                    <div class="mt-3 small text-muted">
                        <i class="bi bi-geo-alt me-1"></i>Delivery: <?= e($order['address']) ?>, <?= e($order['city']) ?>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a class="btn btn-outline-main" href="<?= url('track-order') ?>">Track Another Order</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
