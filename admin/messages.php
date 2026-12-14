<?php
/**
 * CLEAN&FAIRCOS - ADMIN MESSAGES (contact inbox)  (/admin/messages)
 * =====================================================
 * GET  -> list + ?view={id} detail (auto mark read)
 * POST -> action=delete | mark_read
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$adminPage = 'messages';
$viewId = (int)($_GET['view'] ?? 0);

/* ================= POST ACTIONS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $st = db()->prepare('DELETE FROM contact_messages WHERE id = ?');
        $st->execute([$id]);
        flash('success', 'Message deleted.');
        redirect('admin/messages');
    }
    if ($action === 'mark_read' && $id > 0) {
        $st = db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?');
        $st->execute([$id]);
        redirect('admin/messages');
    }
    redirect('admin/messages');
}

/* ================= VIEW DETAIL ================= */
$viewMsg = null;
if ($viewId > 0) {
    $st = db()->prepare('SELECT * FROM contact_messages WHERE id = ? LIMIT 1');
    $st->execute([$viewId]);
    $viewMsg = $st->fetch();
    if ($viewMsg && (int)$viewMsg['is_read'] === 0) {
        db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$viewId]);
    }
}

/* ================= LIST ================= */
$messages = db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200')->fetchAll();

$pageTitle = 'Messages';
include ROOT_PATH . '/admin/includes/admin-header.php';
?>

<div class="row g-4">
    <!-- List -->
    <div class="<?= $viewMsg ? 'col-lg-7' : 'col-12' ?>">
        <h1 class="admin-title mb-4">Contact Messages (<?= count($messages) ?>)</h1>
        <div class="table-wrap">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th style="width: 36px;"></th><th>From</th><th>Subject</th><th>Received</th><th style="width: 130px;">Actions</th></tr></thead>
                    <tbody>
                        <?php if (!$messages): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Inbox khali hai.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($messages as $m): ?>
                            <tr class="<?= (int)$m['is_read'] === 0 ? 'fw-semibold' : '' ?>">
                                <td>
                                    <?php if ((int)$m['is_read'] === 0): ?><i class="bi bi-envelope-fill text-danger" title="Unread"></i>
                                    <?php else: ?><i class="bi bi-envelope-open text-muted" title="Read"></i><?php endif; ?>
                                </td>
                                <td>
                                    <?= e($m['name']) ?>
                                    <div class="text-muted small fw-normal"><?= e($m['email']) ?></div>
                                </td>
                                <td><?= e(mb_substr($m['subject'], 0, 40)) ?></td>
                                <td class="small"><?= date('d M, h:i A', strtotime($m['created_at'])) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/messages?view=' . $m['id']) ?>" title="View"><i class="bi bi-eye"></i></a>
                                    <form style="display:inline" action="<?= url('admin/messages') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Delete this message?"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detail -->
    <?php if ($viewMsg): ?>
        <div class="col-lg-5">
            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h5 class="mb-0">Message #<?= (int)$viewMsg['id'] ?></h5>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/messages') ?>"><i class="bi bi-x-lg"></i></a>
                </div>
                <div class="mb-3 small">
                    <div><strong>From:</strong> <?= e($viewMsg['name']) ?> (<?= e($viewMsg['email']) ?>)</div>
                    <div><strong>Subject:</strong> <?= e($viewMsg['subject']) ?></div>
                    <div><strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($viewMsg['created_at'])) ?></div>
                </div>
                <hr>
                <p style="white-space: pre-line;"><?= e($viewMsg['message']) ?></p>
                <hr>
                <a class="btn btn-primary-adm" href="mailto:<?= e($viewMsg['email']) ?>?subject=Re: <?= e(rawurlencode($viewMsg['subject'])) ?>">
                    <i class="bi bi-reply me-1"></i> Reply via Email
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include ROOT_PATH . '/admin/includes/admin-footer.php'; ?>
