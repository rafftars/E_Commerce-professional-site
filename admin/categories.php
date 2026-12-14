<?php
/**
 * CLEAN&FAIRCOS - ADMIN CATEGORIES  (/admin/categories)
 * =====================================================
 * GET  -> list + add/edit form (?edit={id})
 * POST -> action=add | update | delete
 * Category delete tab ho sakti hai jab us me koi product na ho.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'categories';
$editCat = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $st = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editCat = $st->fetch();
}

/* ================= POST ACTIONS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'update') {
        $name = trim((string)($_POST['name'] ?? ''));
        $id   = (int)($_POST['id'] ?? 0);

        if (mb_strlen($name) < 2) {
            flash('error', 'Category name required hai.');
        } else {
            $uploadErrors = [];
            $newImage = save_uploaded_image('image', 'categories', $uploadErrors);

            if ($uploadErrors) {
                flash('error', implode(' ', $uploadErrors));
            } else {
                $slug = unique_slug($name, 'categories', $id);

                if ($action === 'add') {
                    $st = db()->prepare('INSERT INTO categories (name, slug, image, is_active) VALUES (?, ?, ?, 1)');
                    $st->execute([$name, $slug, $newImage]);
                    flash('success', 'Category added successfully.');
                } else {
                    $st = db()->prepare('SELECT image FROM categories WHERE id = ?');
                    $st->execute([$id]);
                    $old = $st->fetch();
                    $image = $newImage ?: ($old['image'] ?? null);
                    if ($newImage && $old['image'] && $newImage !== $old['image']) {
                        delete_upload($old['image']);
                    }
                    $st = db()->prepare('UPDATE categories SET name = ?, slug = ?, image = ? WHERE id = ?');
                    $st->execute([$name, $slug, $image, $id]);
                    flash('success', 'Category updated successfully.');
                }
            }
        }
        redirect('admin/categories');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT COUNT(*) AS c FROM products WHERE category_id = ?');
        $st->execute([$id]);
        if ((int)$st->fetch()['c'] > 0) {
            flash('error', 'Is category me products hain - pehle un products ki category change karein.');
        } else {
            $st = db()->prepare('SELECT image FROM categories WHERE id = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            if ($row) {
                delete_upload($row['image']);
                $st = db()->prepare('DELETE FROM categories WHERE id = ?');
                $st->execute([$id]);
                flash('success', 'Category deleted.');
            }
        }
        redirect('admin/categories');
    }

    redirect('admin/categories');
}

/* ================= GET: LIST ================= */
$cats = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Categories';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Categories</h1>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-4">
        <div class="card-panel">
            <h5 class="mb-3"><?= $editCat ? 'Edit Category' : 'Add Category' ?></h5>
            <form action="<?= url('admin/categories') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editCat ? 'update' : 'add' ?>">
                <input type="hidden" name="id" value="<?= (int)($editCat['id'] ?? 0) ?>">
                <div class="mb-3">
                    <label class="form-label">Name *</label>
                    <input class="form-control" type="text" name="name" required value="<?= e($editCat['name'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Image <span class="text-muted small">(optional)</span></label>
                    <input class="form-control" type="file" name="image" accept="image/*">
                    <?php if ($editCat && $editCat['image']): ?>
                        <img class="img-fluid rounded-3 border mt-2" src="<?= e(upload_url($editCat['image'])) ?>" style="max-height: 130px;">
                    <?php endif; ?>
                </div>
                <button class="btn btn-primary-adm w-100" type="submit"><?= $editCat ? 'Update' : 'Add' ?> Category</button>
                <?php if ($editCat): ?>
                    <a class="btn btn-outline-secondary w-100 mt-2" href="<?= url('admin/categories') ?>">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- List -->
    <div class="col-lg-8">
        <div class="table-wrap">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Category</th><th>Slug</th><th>Products</th><th style="width: 130px;">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($cats as $c): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($c['image']): ?><img class="thumb" src="<?= e(upload_url($c['image'])) ?>" alt=""><?php endif; ?>
                                        <span class="fw-semibold"><?= e($c['name']) ?></span>
                                    </div>
                                </td>
                                <td class="text-muted small">/<?= e($c['slug']) ?></td>
                                <td><span class="badge-soft bs-blue"><?= (int)$c['product_count'] ?></span></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/categories?edit=' . $c['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form style="display:inline" action="<?= url('admin/categories') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm='Delete category "<?= e($c['name']) ?>"?'><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
