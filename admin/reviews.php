<?php
/**
 * CLEAN&FAIRCOS - ADMIN REVIEWS  (/admin/reviews)
 * =====================================================
 * Reviews & Ratings management:
 *   GET  -> list (filter: all / approved / pending) + "Add Review" form
 *   POST -> action=add | status | delete
 *
 * Admin apni taraf se FAKE/featured review add kar sakta hai
 * (product, reviewer naam, rating, comment) - wo foran approved
 * ho kar product page par live dikhta hai (source='admin').
 * Customer reviews bhi yahan se approve / hide / delete hote hain.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'reviews';
ensure_reviews_table();

/* ================= POST ACTIONS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    /* ---- Fake / featured review add karo ---- */
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $name      = trim((string)($_POST['reviewer_name'] ?? ''));
        $rating    = (int)($_POST['rating'] ?? 5);
        $title     = trim((string)($_POST['title'] ?? ''));
        $comment   = trim((string)($_POST['comment'] ?? ''));
        $verified  = isset($_POST['is_verified']) ? 1 : 0;

        $prod = null;
        if ($productId > 0) {
            $st = db()->prepare('SELECT id, slug, name FROM products WHERE id = ? LIMIT 1');
            $st->execute([$productId]);
            $prod = $st->fetch();
        }

        if (!$prod) {
            flash('error', 'Product select karna zaroori hai.');
        } elseif (mb_strlen($name) < 2) {
            flash('error', 'Reviewer ka naam zaroori hai (e.g. Ayesha K.).');
        } elseif ($rating < 1 || $rating > 5) {
            flash('error', 'Rating 1 se 5 ke darmiyan honi chahiye.');
        } elseif (mb_strlen($comment) < 10) {
            flash('error', 'Review comment kam az kam 10 characters ka ho.');
        } else {
            $title = mb_substr($title, 0, 120);
            $comment = mb_substr($comment, 0, 1500);
            $st = db()->prepare(
                "INSERT INTO reviews (product_id, user_id, reviewer_name, email, rating, title, comment, source, is_verified, status)
                 VALUES (?, NULL, ?, NULL, ?, ?, ?, 'admin', ?, 'approved')"
            );
            $st->execute([$productId, $name, $rating, $title, $comment, $verified]);
            flash('success', 'Review added successfully - product page par live hai.');
        }
        redirect('admin/reviews');
    }

    /* ---- Approve / hide toggle ---- */
    if ($action === 'status') {
        $id  = (int)($_POST['id'] ?? 0);
        $to  = ($_POST['to'] ?? '') === 'approved' ? 'approved' : 'pending';
        $st = db()->prepare('UPDATE reviews SET status = ? WHERE id = ?');
        $st->execute([$to, $id]);
        flash('success', $to === 'approved' ? 'Review approved - ab product page par visible hai.' : 'Review hidden - product page se hat gaya.');
        redirect('admin/reviews');
    }

    /* ---- Delete ---- */
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = db()->prepare('DELETE FROM reviews WHERE id = ?');
        $st->execute([$id]);
        flash('success', 'Review deleted.');
        redirect('admin/reviews');
    }

    redirect('admin/reviews');
}

/* ================= GET: LIST ================= */
$filter = (string)($_GET['f'] ?? 'all');
if (!in_array($filter, ['all', 'approved', 'pending'], true)) {
    $filter = 'all';
}

$sql = 'SELECT r.*, p.name AS product_name, p.slug AS product_slug
        FROM reviews r LEFT JOIN products p ON p.id = r.product_id';
if ($filter === 'approved') {
    $sql .= " WHERE r.status = 'approved'";
} elseif ($filter === 'pending') {
    $sql .= " WHERE r.status = 'pending'";
}
$sql .= " ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.created_at DESC, r.id DESC LIMIT 200";
$reviews = db()->query($sql)->fetchAll();

$prodSt = db()->query('SELECT id, name FROM products WHERE is_active = 1 ORDER BY name');
$products = $prodSt->fetchAll();

$pageTitle = 'Reviews';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Reviews &amp; Ratings
    <span class="text-muted small fw-normal ms-2"><?= count($reviews) ?> review(s)<?= $filter !== 'all' ? ' - filtered' : '' ?></span>
</h1>

<?php if (isset($_GET['f']) && $_GET['f'] === 'pending'): ?>
<div class="alert alert-warning py-2 small">
    <i class="bi bi-hourglass-split me-1"></i>
    Pending reviews product page par NAHI dikhte - Approve karna hoga.
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- ============ ADD REVIEW FORM (admin fake/featured review) ============ -->
    <div class="col-lg-4">
        <div class="card-panel">
            <h5 class="mb-1"><i class="bi bi-plus-circle me-2"></i>Add Review (Admin)</h5>
            <p class="small text-muted mb-3">
                Apni taraf se review add karein - foran <strong>approved</strong> ho kar product page par live ho jayega.
            </p>
            <form action="<?= url('admin/reviews') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">

                <div class="mb-3">
                    <label class="form-label">Product *</label>
                    <select class="form-select" name="product_id" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label">Reviewer Name *</label>
                        <input type="text" class="form-control" name="reviewer_name" maxlength="100" required placeholder="e.g. Ayesha K.">
                    </div>
                    <div class="col-5">
                        <label class="form-label">Rating *</label>
                        <select class="form-select" name="rating">
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Poor</option>
                            <option value="1">1 - Bad</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3 mt-3">
                    <label class="form-label">Review Title <span class="text-muted small">(optional)</span></label>
                    <input type="text" class="form-control" name="title" maxlength="120" placeholder="e.g. Best serum ever">
                </div>

                <div class="mb-3">
                    <label class="form-label">Comment *</label>
                    <textarea class="form-control" name="comment" rows="4" required
                              placeholder="Customer ke andaz me review likhein (Roman Urdu bhi chalega)..."></textarea>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_verified" id="rvVerified" checked>
                    <label class="form-check-label small" for="rvVerified">Verified Purchase badge ke saath dikhayein</label>
                </div>

                <button class="btn btn-primary-adm w-100" type="submit"><i class="bi bi-star me-1"></i> Add Review</button>
            </form>
        </div>
    </div>

    <!-- ============ REVIEWS LIST ============ -->
    <div class="col-lg-8">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-sm <?= $filter === 'all' ? 'btn-primary-adm' : 'btn-outline-secondary' ?>" href="<?= url('admin/reviews') ?>">All</a>
            <a class="btn btn-sm <?= $filter === 'approved' ? 'btn-primary-adm' : 'btn-outline-secondary' ?>" href="<?= url('admin/reviews?f=approved') ?>">
                <i class="bi bi-eye-fill me-1"></i>Approved
            </a>
            <a class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary-adm' : 'btn-outline-secondary' ?>" href="<?= url('admin/reviews?f=pending') ?>">
                <i class="bi bi-hourglass-split me-1"></i>Pending
                <?php
                $pc = (int)db()->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
                if ($pc): ?><span class="badge bg-warning text-dark ms-1"><?= $pc ?></span><?php endif; ?>
            </a>
        </div>

        <div class="table-wrap">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr>
                        <th style="width: 56px;">Rating</th>
                        <th>Reviewer</th>
                        <th>Product</th>
                        <th>Comment</th>
                        <th style="width: 92px;">Status</th>
                        <th style="width: 118px;">Actions</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($reviews as $rv): ?>
                            <tr>
                                <td>
                                    <?= stars_html((float)$rv['rating'], 'stars-sm') ?>
                                    <div class="small text-muted mt-1"><?= (int)$rv['rating'] ?>/5</div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($rv['reviewer_name']) ?></div>
                                    <?php if ($rv['source'] === 'admin'): ?>
                                        <span class="badge-soft bs-purple mt-1 d-inline-block"><i class="bi bi-shield-fill-check"></i> Admin</span>
                                    <?php else: ?>
                                        <span class="badge-soft bs-blue mt-1 d-inline-block"><i class="bi bi-person"></i> Customer</span>
                                    <?php endif; ?>
                                    <?php if ((int)$rv['is_verified'] === 1): ?>
                                        <span class="badge-soft bs-green mt-1 d-inline-block"><i class="bi bi-patch-check"></i> Verified</span>
                                    <?php endif; ?>
                                    <div class="small text-muted mt-1"><?= date('M d, Y', strtotime($rv['created_at'])) ?></div>
                                </td>
                                <td style="max-width: 180px;">
                                    <?php if ($rv['product_slug']): ?>
                                        <a class="small fw-semibold" href="<?= url('product/' . $rv['product_slug']) ?>" target="_blank">
                                            <?= e(mb_strimwidth((string)$rv['product_name'], 0, 42, '...')) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Product deleted</span>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 250px;">
                                    <?php if ($rv['title']): ?>
                                        <div class="fw-semibold small"><?= e($rv['title']) ?></div>
                                    <?php endif; ?>
                                    <div class="small text-muted"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string)$rv['comment']), 0, 90, '...')) ?></div>
                                </td>
                                <td>
                                    <?php if ($rv['status'] === 'approved'): ?>
                                        <span class="badge-soft bs-green"><i class="bi bi-check-circle"></i> Approved</span>
                                    <?php else: ?>
                                        <span class="badge-soft bs-yellow"><i class="bi bi-hourglass-split"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form style="display:inline" action="<?= url('admin/reviews') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?= (int)$rv['id'] ?>">
                                        <?php if ($rv['status'] === 'approved'): ?>
                                            <input type="hidden" name="to" value="pending">
                                            <button class="btn btn-sm btn-outline-warning" type="submit" title="Hide (unapprove)">
                                                <i class="bi bi-eye-slash"></i>
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="to" value="approved">
                                            <button class="btn btn-sm btn-outline-success" type="submit" title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                    <form style="display:inline" action="<?= url('admin/reviews') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$rv['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"
                                                data-confirm='Delete review by "<?= e(mb_strimwidth((string)$rv['reviewer_name'], 0, 30)) ?>" permanently?'>
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$reviews): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Koi review nahi mila.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="small text-muted mt-2">
            <i class="bi bi-info-circle me-1"></i>
            Approved reviews product page par live dikhte hain. Eye-slash button se hide, check button se approve karein.
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
