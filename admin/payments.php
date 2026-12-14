<?php
/**
 * CLEAN&FAIRCOS - ADMIN PAYMENTS (slip verification)  (/admin/payments)
 * =====================================================
 * Bank transfer orders ki receipts verify karne ka dedicated screen.
 * Tabs: Submitted (default - action needed) | Approved | Rejected | Pending
 * POST -> action=approve | reject (order id ke saath)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'payments';
$tab = (string)($_GET['tab'] ?? 'submitted');
$valid = ['submitted', 'approved', 'rejected', 'pending'];
if (!in_array($tab, $valid, true)) {
    $tab = 'submitted';
}

$st = db()->prepare("SELECT * FROM orders WHERE payment_method = 'bank_transfer' AND payment_status = ? ORDER BY id DESC LIMIT 100");
$st->execute([$tab]);
$orders = $st->fetchAll();

$counts = [];
foreach (db()->query("SELECT payment_status, COUNT(*) AS c FROM orders WHERE payment_method = 'bank_transfer' GROUP BY payment_status") as $r) {
    $counts[$r['payment_status']] = (int)$r['c'];
}

/* ================= POST: APPROVE / REJECT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if (in_array($action, ['approve', 'reject'], true) && $id > 0) {
        $new = $action === 'approve' ? 'approved' : 'rejected';
        $st = db()->prepare("UPDATE orders SET payment_status = ? WHERE id = ? AND payment_method = 'bank_transfer'");
        $st->execute([$new, $id]);
        if ($new === 'approved') {
            $st = db()->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ? AND order_status = 'pending'");
            $st->execute([$id]);
        }
        flash('success', 'Payment ' . $new . ' successfully.');
        redirect('admin/payments?tab=' . $tab);
    }
    redirect('admin/payments?tab=' . $tab);
}

$pageTitle = 'Payments';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-2">Payments Verification</h1>
<p class="text-muted mb-4">Customer uploaded receipts check karein aur approve/reject karein.</p>

<ul class="nav nav-pills gap-2 mb-4 flex-wrap">
    <?php foreach ($valid as $s): ?>
        <li class="nav-item">
            <a class="nav-link rounded-pill px-3 <?= $tab === $s ? 'active' : 'text-muted bg-white border' ?>"
               style="<?= $tab === $s ? 'background: var(--adm-primary);' : '' ?>"
               href="<?= url('admin/payments?tab=' . $s) ?>">
                <?= ucfirst($s) ?> (<?= $counts[$s] ?? 0 ?>)
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="row g-4">
    <?php if (!$orders): ?>
        <div class="col-12">
            <div class="card-panel text-center text-muted py-5">
                <i class="bi bi-inbox" style="font-size: 44px;"></i>
                <div class="mt-2">Koi <?= e($tab) ?> payments nahi.</div>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $o): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card-panel h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <a class="fw-bold text-decoration-none" href="<?= url('admin/orders/' . $o['id']) ?>"><?= e($o['order_no']) ?></a>
                        <div class="small text-muted"><?= e($o['name']) ?> - <?= date('d M Y', strtotime($o['created_at'])) ?></div>
                    </div>
                    <span class="badge-soft bs-blue"><?= money((float)$o['total']) ?></span>
                </div>
                <?php if ($o['receipt_image']): ?>
                    <img class="img-fluid rounded-3 border my-2" src="<?= url('payment-receipt/' . $o['id']) ?>" alt="Receipt" style="max-height: 260px; width: 100%; object-fit: contain;">
                <?php else: ?>
                    <div class="text-center text-muted border rounded-3 py-4 my-2 small">
                        <i class="bi bi-file-earmark-x"></i> Receipt abhi upload nahi hui
                    </div>
                <?php endif; ?>
                <?php if ($tab === 'submitted'): ?>
                    <div class="d-flex gap-2 mt-2">
                        <form class="flex-grow-1" action="<?= url('admin/payments?tab=' . $tab) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                            <button class="btn btn-success w-100 btn-sm" type="submit" data-confirm="Approve payment for <?= e($o['order_no']) ?>?"><i class="bi bi-check2"></i> Approve</button>
                        </form>
                        <form class="flex-grow-1" action="<?= url('admin/payments?tab=' . $tab) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                            <button class="btn btn-outline-danger w-100 btn-sm" type="submit" data-confirm="Reject this receipt?"><i class="bi bi-x"></i> Reject</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-secondary w-100 mt-2" href="<?= url('admin/orders/' . $o['id']) ?>">Open Order</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
