<?php
/**
 * CLEAN&FAIRCOS - ADMIN BANNERS  (/admin/banners)
 * =====================================================
 * Home page ka hero slider yahan se manage hota hai:
 *   GET  -> list + add/edit form (?edit={id})
 *   POST -> action=add | update | delete | toggle
 *
 * Image upload uploads/banners/ me hoti hai (save_uploaded_image).
 * Built-in default banners 'assets/banners/...' path se aate hain -
 * jab tak admin nayi image upload na kare wo default hi dikhte hain.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'banners';
ensure_banners_table();

$editBanner = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $st = db()->prepare('SELECT * FROM banners WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editBanner = $st->fetch();
}

/* ================= POST ACTIONS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'update') {
        $id         = (int)($_POST['id'] ?? 0);
        $title      = trim((string)($_POST['title'] ?? ''));
        $subtitle   = trim((string)($_POST['subtitle'] ?? ''));
        $buttonText = trim((string)($_POST['button_text'] ?? ''));
        $buttonLink = trim((string)($_POST['button_link'] ?? ''));
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if (mb_strlen($title) < 2) {
            flash('error', 'Banner heading (title) required hai.');
        } else {
            $uploadErrors = [];
            $newImage = save_uploaded_image('image', 'banners', $uploadErrors);

            if ($uploadErrors) {
                flash('error', implode(' ', $uploadErrors));
            } elseif ($action === 'add' && !$newImage) {
                flash('error', 'Banner image upload karna zaroori hai (JPG/PNG/WEBP, max 3MB).');
            } else {
                if ($action === 'add') {
                    $st = db()->prepare(
                        'INSERT INTO banners (title, subtitle, button_text, button_link, image, sort_order, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $st->execute([$title, $subtitle, $buttonText, $buttonLink, $newImage, $sortOrder, $isActive]);
                    flash('success', 'Banner added successfully - home page par live hai.');
                } else {
                    $st = db()->prepare('SELECT image FROM banners WHERE id = ?');
                    $st->execute([$id]);
                    $old = $st->fetch();
                    $image = $newImage ?: ($old['image'] ?? null);
                    if ($newImage && $old && $old['image'] && $old['image'] !== $newImage && strpos($old['image'], 'assets/') !== 0) {
                        delete_upload($old['image']); /* built-in default image delete nahi karte */
                    }
                    $st = db()->prepare(
                        'UPDATE banners SET title = ?, subtitle = ?, button_text = ?, button_link = ?, image = ?, sort_order = ?, is_active = ? WHERE id = ?'
                    );
                    $st->execute([$title, $subtitle, $buttonText, $buttonLink, $image, $sortOrder, $isActive, $id]);
                    flash('success', 'Banner updated successfully.');
                }
            }
        }
        redirect('admin/banners');
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $st = db()->prepare('UPDATE banners SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?');
        $st->execute([$id]);
        flash('success', 'Banner status changed.');
        redirect('admin/banners');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT image FROM banners WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if ($row) {
            /* uploaded image delete karo, built-in default ko mat chherо */
            if ($row['image'] && strpos($row['image'], 'assets/') !== 0) {
                delete_upload($row['image']);
            }
            $st = db()->prepare('DELETE FROM banners WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Banner deleted.');
        }
        redirect('admin/banners');
    }

    redirect('admin/banners');
}

/* ================= GET: LIST ================= */
$banners = all_banners();

$pageTitle = 'Banners';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Hero Banners
    <span class="text-muted small fw-normal ms-2">Home page slider - <?= count($banners) ?> banner(s)</span>
</h1>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-4">
        <div class="card-panel">
            <h5 class="mb-3"><?= $editBanner ? 'Edit Banner' : 'Add New Banner' ?></h5>
            <form action="<?= url('admin/banners') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editBanner ? 'update' : 'add' ?>">
                <input type="hidden" name="id" value="<?= (int)($editBanner['id'] ?? 0) ?>">

                <div class="mb-3">
                    <label class="form-label">Heading / Title *</label>
                    <textarea class="form-control" name="title" rows="2" required
                              placeholder="Pure Beauty,&#10;Naturally Yours"><?= e($editBanner['title'] ?? '') ?></textarea>
                    <div class="form-text">Enter par dabain to nayi line (dusri line) ban jati hai.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Sub-text <span class="text-muted small">(optional)</span></label>
                    <textarea class="form-control" name="subtitle" rows="2"
                              placeholder="Korean-inspired skincare..."><?= e($editBanner['subtitle'] ?? '') ?></textarea>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Button Text</label>
                        <input class="form-control" type="text" name="button_text" maxlength="60"
                               placeholder="Shop Now" value="<?= e($editBanner['button_text'] ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Button Link</label>
                        <input class="form-control" type="text" name="button_link"
                               placeholder="shop" value="<?= e($editBanner['button_link'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-text mb-3">
                    Link examples: <code>shop</code>, <code>category/serums</code>,
                    <code>contact</code> ya poora URL <code>https://...</code>
                </div>

                <div class="mb-3">
                    <label class="form-label">Banner Image <?= $editBanner ? '' : '*' ?>
                        <span class="text-muted small">(JPG/PNG/WEBP - max 3MB - 1600x700 best)</span>
                    </label>
                    <input class="form-control" type="file" name="image" accept="image/*" <?= $editBanner ? '' : 'required' ?>>
                    <?php if ($editBanner && $editBanner['image']): ?>
                        <img class="img-fluid rounded-3 border mt-2" src="<?= e(banner_image_url($editBanner['image'])) ?>" style="max-height: 130px;">
                    <?php endif; ?>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-6">
                        <label class="form-label">Sort Order</label>
                        <input class="form-control" type="number" name="sort_order" value="<?= (int)($editBanner['sort_order'] ?? (count($banners) + 1)) ?>">
                        <div class="form-text">Chhota number = pehle dikhega</div>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch ms-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="bannerActive"
                                   <?= (!$editBanner || (int)$editBanner['is_active'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bannerActive">Active (slider par dikhega)</label>
                        </div>
                    </div>
                </div>

                <button class="btn btn-primary-adm w-100 mt-3" type="submit">
                    <?= $editBanner ? 'Update' : 'Add' ?> Banner
                </button>
                <?php if ($editBanner): ?>
                    <a class="btn btn-outline-secondary w-100 mt-2" href="<?= url('admin/banners') ?>">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- List -->
    <div class="col-lg-8">
        <div class="table-wrap">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr>
                        <th>Preview</th>
                        <th>Title / Button</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="width: 130px;">Actions</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($banners as $b): ?>
                            <tr>
                                <td style="width: 220px;">
                                    <img class="img-fluid rounded-3 border" src="<?= e(banner_image_url($b['image'])) ?>" alt="" style="max-height: 90px; max-width: 210px; object-fit: cover;">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= nl2br(e($b['title'])) ?></div>
                                    <div class="small text-muted text-truncate" style="max-width: 300px;"><?= e($b['subtitle'] ?? '') ?></div>
                                    <?php if ($b['button_text']): ?>
                                        <span class="badge-soft bs-pink mt-1 d-inline-block">
                                            <i class="bi bi-arrow-right"></i> <?= e($b['button_text']) ?> &rarr; <?= e($b['button_link'] ?: 'shop') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge-soft bs-blue"><?= (int)$b['sort_order'] ?></span></td>
                                <td>
                                    <form style="display:inline" action="<?= url('admin/banners') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <button class="btn btn-sm btn-link text-decoration-none p-0" type="submit"
                                                title="Click to <?= (int)$b['is_active'] === 1 ? 'hide' : 'show' ?>">
                                            <?php if ((int)$b['is_active'] === 1): ?>
                                                <span class="badge-soft bs-green"><i class="bi bi-eye-fill"></i> Active</span>
                                            <?php else: ?>
                                                <span class="badge-soft bs-red"><i class="bi bi-eye-slash-fill"></i> Hidden</span>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/banners?edit=' . $b['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form style="display:inline" action="<?= url('admin/banners') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"
                                                data-confirm='Delete banner "<?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $b['title']), 0, 40, '...')) ?>" permanently?'><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$banners): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Koi banner nahi - pehla banner add karein.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="small text-muted mt-2">
            <i class="bi bi-info-circle me-1"></i>
            Active banners home page slider me chalte hain. Status column se click kar ke hide/show karein.
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
