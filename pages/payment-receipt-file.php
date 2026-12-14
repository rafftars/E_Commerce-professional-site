<?php
/**
 * CLEAN&FAIRCOS - SECURE RECEIPT FILE SERVER  (/?page=payment-receipt&id=X)
 * =====================================================
 * Receipt images normal files ki tarah URL par nahi milti:
 *   - nayi receipts PHP GUARD-file hoti hain (direct URL -> "Forbidden")
 *   - ye image SIRF is PHP route ke through serve hoti hai, aur sirf
 *     jab viewer authorized ho:
 *       1. ADMIN (kisi bhi receipt ko dekh sakta hai - verification ke liye)
 *       2. ORDER OWNER (logged-in customer jis ki order hai)
 *       3. Session 'last_order_no' match (jisne abhi order place kiya)
 *
 * Unauthorized koi bhi -> 403. File na mile -> 404.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$orderId = (int)($_GET['id'] ?? 0);

$st = db()->prepare('SELECT id, order_no, user_id, receipt_image FROM orders WHERE id = ? LIMIT 1');
$st->execute([$orderId]);
$order = $st->fetch();

$admin = current_admin();
$user  = current_user();
$allowed = $order && (
    ($admin !== null)
    || ($user && (int)$order['user_id'] === (int)$user['id'])
    || (($_SESSION['last_order_no'] ?? '') === $order['order_no'])
);

if (!$allowed) {
    http_response_code(403);
    exit('Access denied - this receipt is private.');
}

if (!$order['receipt_image']) {
    http_response_code(404);
    exit('No receipt uploaded for this order.');
}

/* Path traversal safe: sirf filename DB se + basename() */
$file = UPLOAD_PATH . '/receipts/' . basename($order['receipt_image']);
if (!is_file($file)) {
    http_response_code(404);
    exit('Receipt file not found.');
}

/* Content parho - agar PHP guard-file hai to guard prefix hata do */
$raw = file_get_contents($file);
if ($raw === false) {
    http_response_code(404);
    exit('Receipt file not readable.');
}
if (strncmp($raw, '<?php', 5) === 0) {
    $raw = substr($raw, strlen(receipt_guard_prefix()));
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
header('Content-Type: ' . ($finfo->buffer($raw) ?: 'application/octet-stream'));
header('Content-Length: ' . (string)strlen($raw));
header('Cache-Control: private, max-age=0, no-cache');
header('X-Content-Type-Options: nosniff');
echo $raw;
exit;
