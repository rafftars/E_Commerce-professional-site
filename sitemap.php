<?php
/**
 * CLEAN&FAIRCOS - SITEMAP  (/sitemap.php)
 * =====================================================
 * SEO XML sitemap - saari active categories, products aur static pages.
 * Google Search Console me apnidomain.com/sitemap.php submit karein.
 */
if (!defined('NURA')) {
    /* Direct access (browser se /sitemap.php) - bootstrap karo */
    define('NURA', true);
    require_once __DIR__ . '/includes/config.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once ROOT_PATH . '/includes/database.php';
    require_once ROOT_PATH . '/includes/functions.php';
}

header('Content-Type: application/xml; charset=utf-8');

$urls = [];

/* Static pages */
$static = [
    ['loc' => url(''),            'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => url('shop'),        'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => url('about'),       'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => url('contact'),     'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => url('track-order'), 'priority' => '0.3', 'changefreq' => 'monthly'],
];
foreach ($static as $s) {
    $urls[] = ['loc' => full_url($s['loc']), 'lastmod' => date('Y-m-d'), 'priority' => $s['priority'], 'changefreq' => $s['changefreq']];
}

/* Categories */
try {
    foreach (all_categories() as $c) {
        $urls[] = ['loc' => full_url(url('category/' . $c['slug'])), 'lastmod' => date('Y-m-d', strtotime($c['created_at'])), 'priority' => '0.8', 'changefreq' => 'weekly'];
    }

    /* Products */
    foreach (db()->query('SELECT slug, created_at FROM products WHERE is_active = 1 ORDER BY id DESC LIMIT 1000') as $p) {
        $urls[] = ['loc' => full_url(url('product/' . $p['slug'])), 'lastmod' => date('Y-m-d', strtotime($p['created_at'])), 'priority' => '0.8', 'changefreq' => 'weekly'];
    }
} catch (Throwable $e) {
    /* DB ready nahi - sirf static pages */
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="https://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
    <url>
        <loc><?= e($u['loc']) ?></loc>
        <lastmod><?= e($u['lastmod']) ?></lastmod>
        <changefreq><?= e($u['changefreq']) ?></changefreq>
        <priority><?= e($u['priority']) ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
