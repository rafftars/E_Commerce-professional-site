<?php
/**
 * CLEAN&FAIRCOS - ADMIN PRODUCT ADD/EDIT FORM
 * (/admin/products/new  |  /admin/products/edit/{id})
 * =====================================================
 * GET  -> khali form (new) ya prefilled (edit)
 * POST -> save: validation + image upload + unique slug
 *
 * Slug SEO-friendly hota hai; khali chhodo to name se auto banta hai.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'products';

/* Route detect: 'admin/products/new' ya 'admin/products/edit/{id}' */
$isNew  = ($nuraRoutePath ?? '') === 'admin/products/new';
$editId = $isNew ? 0 : (int)($_GET['id'] ?? 0);

$product = null;
if ($editId > 0) {
    $st = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $product = $st->fetch();
    if (!$product) {
        flash('error', 'Product not found.');
        redirect('admin/products');
    }
}

$cats = all_categories();

/* ================= POST: SAVE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim((string)($_POST['name'] ?? ''));
    $slug       = trim((string)($_POST['slug'] ?? ''));
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $concern    = trim((string)($_POST['concern'] ?? ''));
    $price      = (float)($_POST['price'] ?? 0);
    $salePrice  = isset($_POST['sale_price']) && $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $stock      = max(0, (int)($_POST['stock'] ?? 0));
    $shortDesc  = trim((string)($_POST['short_desc'] ?? ''));
    $description= trim((string)($_POST['description'] ?? ''));
    $isActive   = isset($_POST['is_active']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

    $errors = [];
    if (mb_strlen($name) < 2)                                  $errors[] = 'Product name required hai.';
    if ($price <= 0)                                           $errors[] = 'Price 0 se bara hona chahiye.';
    if ($salePrice !== null && $salePrice >= $price)           $errors[] = 'Sale price normal price se KAM honi chahiye.';
    if (!$categoryId || !in_array($categoryId, array_column($cats, 'id'))) $errors[] = 'Category select karein.';
    if (mb_strlen($description) < 10)                          $errors[] = 'Description likhna zaroori hai.';

    /* Image upload (optional) */
    $uploadErrors = [];
    $newImage = save_uploaded_image('image', 'products', $uploadErrors);
    $errors = array_merge($errors, $uploadErrors);

    if (!$errors) {
        /* Unique slug (name ya manual slug se) */
        $slug = unique_slug($slug !== '' ? $slug : $name, 'products', $editId);

        if ($isNew) {
            $st = db()->prepare(
                'INSERT INTO products (category_id, name, slug, concern, price, sale_price, stock, short_desc, description, image, is_featured, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$categoryId, $name, $slug, $concern !== '' ? $concern : null, $price, $salePrice, $stock, $shortDesc, $description, $newImage, $isFeatured, $isActive, date('Y-m-d H:i:s')]);
            flash('success', 'Product "' . $name . '" added successfully!');
        } else {
            /* image replace ho to purani delete */
            $imageToSave = $newImage ?: $product['image'];
            if ($newImage && $product['image'] && $newImage !== $product['image']) {
                delete_upload($product['image']);
            }
            $st = db()->prepare(
                'UPDATE products SET category_id = ?, name = ?, slug = ?, concern = ?, price = ?, sale_price = ?, stock = ?, short_desc = ?, description = ?, image = ?, is_featured = ?, is_active = ? WHERE id = ?'
            );
            $st->execute([$categoryId, $name, $slug, $concern !== '' ? $concern : null, $price, $salePrice, $stock, $shortDesc, $description, $imageToSave, $isFeatured, $isActive, $editId]);
            flash('success', 'Product updated successfully!');
        }
        redirect('admin/products');
    }

    flash('error', implode(' ', $errors));
    redirect($isNew ? 'admin/products/new' : 'admin/products/edit/' . $editId);
}

/* ================= GET: RENDER ================= */
$pageTitle = $isNew ? 'Add Product' : 'Edit Product';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <h1 class="admin-title mb-0"><?= $isNew ? 'Add New Product' : 'Edit Product' ?></h1>
    <a class="btn btn-outline-secondary" href="<?= url('admin/products') ?>"><i class="bi bi-arrow-left me-1"></i> Back to Products</a>
</div>

<form action="<?= $isNew ? url('admin/products/new') : url('admin/products/edit/' . $editId) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card-panel">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Product Name *</label>
                        <input class="form-control" type="text" name="name" required
                               value="<?= e($product['name'] ?? '') ?>" placeholder="e.g. Korean Black Rice Face Wash">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">URL Slug <span class="text-muted small">(SEO friendly)</span></label>
                        <input class="form-control" type="text" name="slug"
                               value="<?= e($product['slug'] ?? '') ?>" placeholder="korean-black-rice-face-wash">
                        <div class="form-text">Khali chhoda to name se auto banega. /product/{slug}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)($product['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Concern <span class="text-muted small">(optional)</span></label>
                        <select class="form-select" name="concern">
                            <option value="">None</option>
                            <?php foreach (['acne', 'brightening', 'hydration', 'anti-aging', 'sun-protection', 'hair-fall', 'dryness'] as $c): ?>
                                <option value="<?= $c ?>" <?= ($product['concern'] ?? '') === $c ? 'selected' : '' ?>><?= e(ucfirst(str_replace('-', ' ', $c))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price (Rs.) *</label>
                        <input class="form-control" type="number" step="0.01" min="1" name="price" required value="<?= e($product['price'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sale Price (Rs.)</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="sale_price" value="<?= e($product['sale_price'] ?? '') ?>" placeholder="Optional discount price">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stock Qty *</label>
                        <input class="form-control" type="number" min="0" name="stock" required value="<?= e($product['stock'] ?? '10') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Short Description <span class="text-muted small">(product card + meta description)</span></label>
                        <textarea class="form-control" name="short_desc" rows="2" maxlength="500"><?= e($product['short_desc'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Full Description *</label>
                        <textarea class="form-control" name="description" rows="6" required><?= e($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-panel">
                <h5 class="mb-3">Product Image</h5>
                <img id="imagePreview" class="img-fluid rounded-3 border mb-3 <?= ($product['image'] ?? '') ? '' : 'd-none' ?>"
                     src="<?= e(upload_url($product['image'] ?? null) ?: '') ?>" alt="preview" style="max-height: 220px;">
                <input class="form-control" type="file" name="image" id="imageInput" accept="image/*">
                <div class="form-text">JPG/PNG/WEBP, max 3MB.<?= $product ? ' Nayi image upload karne par purani replace ho jayegi.' : '' ?></div>
            </div>

            <div class="card-panel mt-3">
                <h5 class="mb-3">Visibility</h5>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="isActive" <?= (int)($product['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isActive">Active (store par visible)</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="isFeatured" <?= (int)($product['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isFeatured">Featured (Best Sellers section)</label>
                </div>
                <button class="btn btn-primary-adm w-100 mt-4" type="submit">
                    <i class="bi bi-check-lg me-1"></i> <?= $isNew ? 'Save Product' : 'Update Product' ?>
                </button>
            </div>
        </div>
    </div>
</form>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
