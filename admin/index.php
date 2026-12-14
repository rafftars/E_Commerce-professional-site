<?php
/**
 * CLEAN&FAIRCOS - ADMIN DASHBOARD  (/admin)
 * =====================================================
 * Business overview: sales, orders, products, customers +
 * low stock alerts + recent orders table.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'dashboard';

/* ---- Stats ---- */
$totalSales = (float)db()->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
$ordersCount = (int)db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$productsCount = (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$customersCount = (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

/* ---- Low stock ---- */
$lowStock = db()->query('SELECT id, name, slug, stock, image FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock ASC LIMIT 6')->fetchAll();

/* ---- Recent orders ---- */
$recentOrders = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 8')->fetchAll();

/* ---- Best sellers ---- */
$bestSellers = db()->query(
    'SELECT product_name, SUM(qty) AS sold FROM order_items GROUP BY product_name ORDER BY sold DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Dashboard';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Dashboard</h1>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="icon" style="background: #c64a76;"><i class="bi bi-cash-coin"></i></div>
            <div>
                <h3><?= money($totalSales) ?></h3>
                <div class="label">Total Sales</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="icon" style="background: #2f6fd0;"><i class="bi bi-bag-check"></i></div>
            <div>
                <h3><?= $ordersCount ?></h3>
                <div class="label">Total Orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="icon" style="background: #e0a52c;"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <h3><?= $pendingCount ?></h3>
                <div class="label">Pending Orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="icon" style="background: #2e9e6b;"><i class="bi bi-people"></i></div>
            <div>
                <h3><?= $customersCount ?></h3>
                <div class="label">Customers</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent orders -->
    <div class="col-lg-8">
        <div class="card-panel mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Orders</h5>
                <a class="btn btn-sm btn-primary-adm" href="<?= url('admin/orders') ?>">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Order No</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($o['order_no']) ?></td>
                                <td><?= e($o['name']) ?> <span class="text-muted small">(<?= e($o['city']) ?>)</span></td>
                                <td><?= money((float)$o['total']) ?></td>
                                <td><span class="badge-soft bs-<?= $o['order_status'] === 'delivered' ? 'green' : ($o['order_status'] === 'cancelled' ? 'red' : ($o['order_status'] === 'shipped' ? 'purple' : ($o['order_status'] === 'processing' ? 'blue' : 'yellow'))) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
                                <td><span class="badge-soft bs-<?= $o['payment_status'] === 'approved' ? 'green' : ($o['payment_status'] === 'submitted' ? 'blue' : ($o['payment_status'] === 'rejected' ? 'red' : 'gray')) ?>"><?= e(ucfirst($o['payment_status'])) ?></span></td>
                                <td><a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/orders/' . $o['id']) ?>"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Best sellers -->
        <div class="card-panel">
            <h5 class="mb-3">Best Sellers</h5>
            <?php if (!$bestSellers): ?>
                <p class="text-muted small mb-0">Abhi koi sales data nahi.</p>
            <?php else: ?>
                <?php foreach ($bestSellers as $b): $max = (int)$bestSellers[0]['sold']; ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= e($b['product_name']) ?></span><strong><?= (int)$b['sold'] ?> sold</strong>
                        </div>
                        <div class="progress" style="height: 7px;">
                            <div class="progress-bar bg-danger" style="width: <?= max(8, (int)round(((int)$b['sold'] / max(1, $max)) * 100)) ?>%; background: var(--adm-primary) !important;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right column -->
    <div class="col-lg-4">
        <div class="card-panel mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle text-warning me-1"></i>Low Stock</h5>
                <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/products') ?>">Manage</a>
            </div>
            <?php if (!$lowStock): ?>
                <p class="text-muted small mb-0">Sab products ka stock theek hai.</p>
            <?php else: ?>
                <?php foreach ($lowStock as $p): ?>
                    <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                        <img class="thumb" src="<?= e(image_or_default($p['image'])) ?>" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px;">
                        <div class="flex-grow-1 small">
                            <a class="fw-semibold text-dark text-decoration-none" href="<?= url('admin/products/edit/' . $p['id']) ?>"><?= e(mb_substr($p['name'], 0, 32)) ?></a>
                            <div class="text-muted"><?= (int)$p['stock'] ?> in stock</div>
                        </div>
                        <span class="badge-soft <?= (int)$p['stock'] === 0 ? 'bs-red' : 'bs-yellow' ?>"><?= (int)$p['stock'] === 0 ? 'OUT' : 'LOW' ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card-panel">
            <h5 class="mb-3">Quick Actions</h5>
            <div class="d-grid gap-2">
                <a class="btn btn-outline-secondary text-start" href="<?= url('admin/products/new') ?>"><i class="bi bi-plus-circle me-2"></i>Add New Product</a>
                <a class="btn btn-outline-secondary text-start" href="<?= url('admin/payments') ?>"><i class="bi bi-cash-coin me-2"></i>Verify Payments (<?= $slipPayments ?>)</a>
                <a class="btn btn-outline-secondary text-start" href="<?= url('admin/messages') ?>"><i class="bi bi-envelope me-2"></i>Read Messages (<?= $unreadMessages ?>)</a>
                <a class="btn btn-outline-secondary text-start" href="<?= url('admin/settings') ?>"><i class="bi bi-gear me-2"></i>Store Settings</a>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
