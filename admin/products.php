<?php
/**
 * CLEAN&FAIRCOS - ADMIN PRODUCTS LIST  (/admin/products)
 * =====================================================
 * GET  -> products table (search + category filter)
 * POST -> action=delete (image file bhi delete hoti hai)
 * Add/Edit product-form.php se hota hai.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'products';
$q = trim((string)($_GET['q'] ?? ''));
$catFilter = (int)($_GET['cat'] ?? 0);

/* ---------- POST: DELETE ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $st = db()->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if ($row) {
        delete_upload($row['image']);
        $st = db()->prepare('DELETE FROM products WHERE id = ?');
        $st->execute([$id]);
        flash('success', 'Product deleted successfully.');
    }
    redirect('admin/products');
}

/* ---------- GET: LIST ---------- */
$where  = [];
$args   = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.slug LIKE ?)';
    $args[]  = '%' . $q . '%';
    $args[]  = '%' . $q . '%';
}
if ($catFilter > 0) {
    $where[] = 'p.category_id = ?';
    $args[]  = $catFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare(
    "SELECT p.*, c.name AS cat_name
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     $whereSql ORDER BY p.id DESC LIMIT 300"
);
$st->execute($args);
$products = $st->fetchAll();
$cats = all_categories();

$pageTitle = 'Products';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="admin-title mb-0">Products (<?= count($products) ?>)</h1>
    <a class="btn btn-primary-adm" href="<?= url('admin/products/new') ?>"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
</div>

<div class="card-panel mb-3">
    <form class="row g-2 align-items-center" method="get" action="<?= url('admin/products') ?>">
        <div class="col-md-5">
            <input class="form-control" type="text" name="q" placeholder="Search by name or slug..." value="<?= e($q) ?>">
        </div>
        <div class="col-md-4">
            <select class="form-select" name="cat">
                <option value="0">All categories</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-search me-1"></i> Filter</button>
        </div>
    </form>
</div>

<div class="table-wrap">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Product</th><th>Category</th><th>Price</th><th>Stock</th>
                    <th>Featured</th><th>Status</th><th style="width: 110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$products): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Koi product nahi mila.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img class="thumb" src="<?= e(image_or_default($p['image'])) ?>" alt="">
                                <div>
                                    <div class="fw-semibold"><?= e($p['name']) ?></div>
                                    <div class="text-muted small">/<?= e($p['slug']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($p['cat_name'] ?? '-') ?></td>
                        <td>
                            <?= money(effective_price($p)) ?>
                            <?php if ((float)$p['sale_price'] > 0): ?>
                                <div class="text-muted small"><s><?= money($p['price']) ?></s></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$p['stock'] === 0): ?><span class="badge-soft bs-red">OUT</span>
                            <?php elseif ((int)$p['stock'] <= 5): ?><span class="badge-soft bs-yellow"><?= (int)$p['stock'] ?></span>
                            <?php else: ?><span class="badge-soft bs-green"><?= (int)$p['stock'] ?></span><?php endif; ?>
                        </td>
                        <td><?= (int)$p['is_featured'] === 1 ? '<i class="bi bi-star-fill text-warning"></i>' : '-' ?></td>
                        <td><?= (int)$p['is_active'] === 1 ? '<span class="badge-soft bs-green">Active</span>' : '<span class="badge-soft bs-gray">Hidden</span>' ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/products/edit/' . $p['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form style="display:inline" action="<?= url('admin/products') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm='Delete "<?= e($p['name']) ?>" permanently?'><i class="bi bi-trash3"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
