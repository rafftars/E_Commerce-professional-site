<?php
/**
 * CLEAN&FAIRCOS - ADMIN ORDERS LIST  (/admin/orders)
 * =====================================================
 * Status tabs se filter + quick stats. Detail order-view.php me.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'orders';
$status = (string)($_GET['status'] ?? 'all');
$valid = ['all', 'pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
if (!in_array($status, $valid, true)) {
    $status = 'all';
}

if ($status === 'all') {
    $orders = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 200')->fetchAll();
} else {
    $st = db()->prepare('SELECT * FROM orders WHERE order_status = ? ORDER BY id DESC LIMIT 200');
    $st->execute([$status]);
    $orders = $st->fetchAll();
}

$counts = [];
foreach (db()->query('SELECT order_status, COUNT(*) AS c FROM orders GROUP BY order_status') as $r) {
    $counts[$r['order_status']] = (int)$r['c'];
}
$counts['all'] = array_sum($counts);

$pageTitle = 'Orders';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Orders (<?= $counts['all'] ?>)</h1>

<ul class="nav nav-pills gap-2 mb-3 flex-wrap">
    <?php foreach ($valid as $s): ?>
        <li class="nav-item">
            <a class="nav-link rounded-pill px-3 <?= $status === $s ? 'active' : 'text-muted bg-white border' ?>"
               style="<?= $status === $s ? 'background: var(--adm-primary);' : '' ?>"
               href="<?= url('admin/orders' . ($s === 'all' ? '' : '?status=' . $s)) ?>">
                <?= ucfirst($s) ?> (<?= $counts[$s] ?? 0 ?>)
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="table-wrap">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>Order No</th><th>Date</th><th>Customer</th><th>City</th><th>Total</th><th>Payment</th><th>Method</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (!$orders): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Koi orders nahi.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($o['order_no']) ?></td>
                        <td class="small"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                        <td>
                            <?= e($o['name']) ?>
                            <div class="text-muted small"><?= e($o['phone']) ?></div>
                        </td>
                        <td><?= e($o['city']) ?></td>
                        <td class="fw-bold"><?= money((float)$o['total']) ?></td>
                        <td><span class="badge-soft bs-<?= $o['payment_status'] === 'approved' ? 'green' : ($o['payment_status'] === 'submitted' ? 'blue' : ($o['payment_status'] === 'rejected' ? 'red' : 'gray')) ?>"><?= e(ucfirst($o['payment_status'])) ?></span></td>
                        <td class="small"><?= $o['payment_method'] === 'cod' ? 'COD' : 'Bank' ?></td>
                        <td><span class="badge-soft bs-<?= $o['order_status'] === 'delivered' ? 'green' : ($o['order_status'] === 'cancelled' ? 'red' : ($o['order_status'] === 'shipped' ? 'purple' : ($o['order_status'] === 'processing' ? 'blue' : 'yellow'))) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
                        <td><a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/orders/' . $o['id']) ?>"><i class="bi bi-eye"></i> View</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
