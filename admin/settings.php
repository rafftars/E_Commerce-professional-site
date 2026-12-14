<?php
/**
 * CLEAN&FAIRCOS - ADMIN SETTINGS  (/admin/settings)
 * =====================================================
 * Site-wide settings form (settings table me key/value save).
 * Keys: site_name, tagline, announcement, contact info, cities,
 * shipping fee, free shipping minimum, bank details, social links.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'settings';

$keys = [
    'site_name'     => ['Site Name', 'text'],
    'site_tagline'  => ['Tagline', 'text'],
    'announcement'  => ['Announcement Bar Text', 'text'],
    'phone'         => ['Phone', 'text'],
    'whatsapp'      => ['WhatsApp Number (92XXXXXXXXXX format)', 'text'],
    'email'         => ['Email', 'text'],
    'address'       => ['Address', 'text'],
    'cities'        => ['Delivery Cities (comma separated)', 'textarea'],
    'shipping_flat' => ['Flat Shipping Fee (Rs.)', 'number'],
    'free_shipping_min' => ['Free Shipping Minimum (Rs.)', 'number'],
    'bank_details'  => ['Bank Account Details (payment page par dikhta hai)', 'textarea'],
    'facebook'      => ['Facebook URL', 'text'],
    'instagram'     => ['Instagram URL', 'text'],
];

/* ================= POST: SAVE ALL ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkSt = db()->prepare('SELECT id FROM settings WHERE skey = ? LIMIT 1');
    $updateSt = db()->prepare('UPDATE settings SET svalue = ? WHERE skey = ?');
    $insertSt = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)');

    foreach (array_keys($keys) as $k) {
        $value = trim((string)($_POST[$k] ?? ''));
        $checkSt->execute([$k]);
        if ($checkSt->fetch()) {
            $updateSt->execute([$value, $k]);
        } else {
            $insertSt->execute([$k, $value]);
        }
    }
    flash('success', 'Settings saved successfully!');
    redirect('admin/settings');
}

/* ================= GET: RENDER ================= */
$pageTitle = 'Settings';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<h1 class="admin-title mb-4">Store Settings</h1>

<form action="<?= url('admin/settings') ?>" method="post">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-panel">
                <h5 class="mb-3"><i class="bi bi-shop me-2"></i>General</h5>
                <?php foreach (['site_name', 'site_tagline', 'announcement'] as $k): ?>
                    <div class="mb-3">
                        <label class="form-label"><?= e($keys[$k][0]) ?></label>
                        <?php if ($keys[$k][1] === 'textarea'): ?>
                            <textarea class="form-control" name="<?= $k ?>" rows="2"><?= e(setting($k)) ?></textarea>
                        <?php else: ?>
                            <input class="form-control" type="<?= $keys[$k][1] === 'number' ? 'number' : 'text' ?>" name="<?= $k ?>" value="<?= e(setting($k)) ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card-panel mt-3">
                <h5 class="mb-3"><i class="bi bi-truck me-2"></i>Shipping</h5>
                <div class="mb-3">
                    <label class="form-label">Flat Shipping Fee (Rs.)</label>
                    <input class="form-control" type="number" min="0" name="shipping_flat" value="<?= e(setting('shipping_flat', '150')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Free Shipping Minimum (Rs.)</label>
                    <input class="form-control" type="number" min="0" name="free_shipping_min" value="<?= e(setting('free_shipping_min', '2500')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Delivery Cities (comma separated)</label>
                    <textarea class="form-control" name="cities" rows="3"><?= e(setting('cities')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-panel">
                <h5 class="mb-3"><i class="bi bi-telephone me-2"></i>Contact</h5>
                <?php foreach (['phone', 'whatsapp', 'email', 'address'] as $k): ?>
                    <div class="mb-3">
                        <label class="form-label"><?= e($keys[$k][0]) ?></label>
                        <input class="form-control" type="text" name="<?= $k ?>" value="<?= e(setting($k)) ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card-panel mt-3">
                <h5 class="mb-3"><i class="bi bi-bank me-2"></i>Payment / Social</h5>
                <div class="mb-3">
                    <label class="form-label"><?= e($keys['bank_details'][0]) ?></label>
                    <textarea class="form-control" name="bank_details" rows="5"><?= e(setting('bank_details')) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Facebook URL</label>
                    <input class="form-control" type="text" name="facebook" value="<?= e(setting('facebook')) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Instagram URL</label>
                    <input class="form-control" type="text" name="instagram" value="<?= e(setting('instagram')) ?>">
                </div>
                <button class="btn btn-primary-adm w-100" type="submit"><i class="bi bi-save me-1"></i> Save All Settings</button>
            </div>
        </div>
    </div>
</form>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
