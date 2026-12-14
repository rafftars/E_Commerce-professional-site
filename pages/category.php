<?php
/**
 * CLEAN&FAIRCOS - CATEGORY PAGE  (/category/{slug})
 * =====================================================
 * Slug URL se category dhoondti hai aur shop page ko reuse karti hai
 * (category filter ke saath). Category na mile to proper 404.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$slug = trim((string)($_GET['slug'] ?? ''));
$cat  = $slug !== '' ? find_category_by_slug($slug) : null;

if (!$cat) {
    http_response_code(404);
    include ROOT_PATH . '/pages/404.php';
    return;
}

/* shop.php ko batate hain ke ye category ka filter hai */
$_GET['category'] = $cat['slug'];
require ROOT_PATH . '/pages/shop.php';
