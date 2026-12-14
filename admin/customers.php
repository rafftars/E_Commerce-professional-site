<?php
/**
 * CLEAN&FAIRCOS - ADMIN CUSTOMERS  (/admin/customers)
 * =====================================================
 * Customers list + order counts + active/deactivate toggle.
 * POST -> action=toggle (account block/unblock)
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'customers';
$q = trim((string)($_GET['q'] ?? ''));

/* ================= POST: TOGGLE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id = (int)($_POST['id'] ?? 0);
    $st = db()->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'customer'");
    $st->execute([$id]);
    flash('success', 'Customer account status changed.');
    redirect('admin/customers');
}

/* ================= GET: LIST ================= */
$whereSql = '';
$args = [];
if ($q !== '') {
    $whereSql = 'WHERE (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $q . '%';
    $args = [$like, $like, $like];
}
$st = db()->prepare(
    "SELECT u.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total), 0) AS spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     $whereSql
     GROUP BY u.id
     ORDER BY u.id DESC
     LIMIT 200"
);
$st->execute($args);
$customers = $st->fetchAll();

$pageTitle = 'Customers';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Customers (<?= count($customers) ?>)</h1>

<div class="card-panel mb-3">
    <form class="row g-2" method="get" action="<?= url('admin/customers') ?>">
        <div class="col-md-6">
            <input class="form-control" type="text" name="q" placeholder="Search name, email or phone..." value="<?= e($q) ?>">
        </div>
        <div class="col-md-3">
            <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-search me-1"></i> Search</button>
        </div>
    </form>
</div>

<div class="table-wrap">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php if (!$customers): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Koi customer nahi mila.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($c['name']) ?></div>
                            <div class="text-muted small"><?= e($c['email']) ?></div>
                        </td>
                        <td><?= e($c['phone'] ?? '-') ?></td>
                        <td><span class="badge-soft bs-blue"><?= (int)$c['order_count'] ?></span></td>
                        <td><?= money((float)$c['spent']) ?></td>
                        <td class="small"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                        <td><?= (int)$c['is_active'] === 1 ? '<span class="badge-soft bs-green">Active</span>' : '<span class="badge-soft bs-red">Blocked</span>' ?></td>
                        <td>
                            <form action="<?= url('admin/customers') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <?php if ((int)$c['is_active'] === 1): ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm='Block "<?= e($c['name']) ?>"? Wo login nahi kar sakega.'><i class="bi bi-lock"></i> Block</button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-unlock"></i> Unblock</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
