<?php
/**
 * CLEAN&FAIRCOS - SHOP PAGE  (/?page=shop)
 * =====================================================
 * Filters: ?q= search | ?category= | ?concern= | ?sort= | ?p= (pagination)
 * ('page' router ke liye reserved hai - pagination ke liye 'p' use hota hai)
 * Category page (/?page=category&slug=) bhi isi page ko reuse karta hai.
 * Har filter PDO prepared statements me jata hai (SQL injection safe).
 */
if (!defined('NURA')) { http_response_code(403); exit; }

/* ---------- 1) FILTERS padho (safe) ---------- */
$q        = trim((string)($_GET['q'] ?? ''));
$catSlug  = trim((string)($_GET['category'] ?? ''));
$concern  = trim((string)($_GET['concern'] ?? ''));
$sort     = (string)($_GET['sort'] ?? 'latest');
$pageNo   = max(1, (int)($_GET['p'] ?? 1));
$perPage  = 12;

$activeCat = null;
if ($catSlug !== '') {
    $activeCat = find_category_by_slug($catSlug);
    if (!$activeCat) {
        http_response_code(404);
        include ROOT_PATH . '/pages/404.php';
        return;
    }
}

/* ---------- 2) SORT (whitelist - direct SQL me naam nahi jata) ---------- */
$sortMap = [
    'latest'    => 'p.created_at DESC, p.id DESC',
    'price-low' => 'effective ASC, p.id ASC',
    'price-high'=> 'effective DESC, p.id DESC',
    'name'      => 'p.name ASC',
];
$orderBy = $sortMap[$sort] ?? $sortMap['latest'];

/* ---------- 3) WHERE build (prepared statement placeholders) ---------- */
$where  = ['p.is_active = 1'];
$args   = [];
if ($activeCat) {
    $where[] = 'p.category_id = ?';
    $args[]  = (int)$activeCat['id'];
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.short_desc LIKE ? OR p.description LIKE ?)';
    $like    = '%' . $q . '%';
    array_push($args, $like, $like, $like);
}
if ($concern !== '') {
    $where[] = 'p.concern = ?';
    $args[]  = $concern;
}
$whereSql = implode(' AND ', $where);

/* ---------- 4) COUNT + DATA ---------- */
$st = db()->prepare("SELECT COUNT(*) AS c FROM products p WHERE $whereSql");
$st->execute($args);
$total    = (int)$st->fetch()['c'];
$lastPage = max(1, (int)ceil($total / $perPage));
$pageNo   = min($pageNo, $lastPage);
$offset   = ($pageNo - 1) * $perPage;

$st = db()->prepare(
    "SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
            COALESCE(NULLIF(p.sale_price, 0), p.price) AS effective
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE $whereSql
     ORDER BY $orderBy
     LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
);
$st->execute($args);
$products = $st->fetchAll();

/* ---------- 5) PAGE META (SEO) ---------- */
if ($activeCat) {
    $pageTitle = $activeCat['name'] . ' - ' . setting('site_name', 'Clean&FairCos');
    $metaDesc  = 'Buy ' . $activeCat['name'] . ' online in Pakistan at ' . setting('site_name', 'Clean&FairCos') . '. ' . ($activeCat['name'] ? 'Best prices, COD and free shipping over Rs. 2,500.' : '');
    $canonical = full_url(url('category/' . $activeCat['slug']));
} else {
    $pageTitle = 'Shop All Products - ' . setting('site_name', 'Clean&FairCos');
    $metaDesc  = 'Browse all skincare, face wash, serums, moisturizers, body and hair care products at ' . setting('site_name', 'Clean&FairCos') . '.';
    $canonical = full_url(url('shop'));
}
if ($pageNo > 1) { $canonical .= '&p=' . $pageNo; }

$cats  = all_categories();
$cList = ['acne' => 'Acne', 'brightening' => 'Brightening', 'hydration' => 'Hydration', 'anti-aging' => 'Anti-Aging', 'sun-protection' => 'Sun Protection', 'hair-fall' => 'Hair Fall', 'dryness' => 'Dryness'];

/** Current filters ke saath naya URL banata hai (pagination/sort ke liye) */
function shop_q(array $overrides = []): string
{
    /* 'page' router ka hai hata do; 'p' (pagination number) bhi fresh rakho
       - overrides me p aaye to wo lag jayega */
    $qs = array_merge(array_diff_key($_GET, ['page' => 1, 'p' => 1]), $overrides);
    unset($qs['page']);
    return url('shop?' . http_build_query($qs));
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active"><?= $activeCat ? e($activeCat['name']) : 'Shop' ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row">
        <!-- ============ SIDEBAR FILTERS ============ -->
        <div class="col-lg-3">
            <div class="filter-card">
                <h6><i class="bi bi-funnel me-2"></i>Categories</h6>
                <ul class="filter-list">
                    <li><a href="<?= url('shop?' . http_build_query(array_diff_key($_GET, ['category' => 1, 'page' => 1, 'p' => 1]))) ?>" class="<?= !$activeCat ? 'active' : '' ?>">All Products</a></li>
                    <?php foreach ($cats as $c): ?>
                        <li><a class="<?= $activeCat && $activeCat['id'] == $c['id'] ? 'active' : '' ?>"
                               href="<?= url('shop?category=' . $c['slug']) ?>"><?= e($c['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="filter-card">
                <h6><i class="bi bi-heart-pulse me-2"></i>Concerns</h6>
                <ul class="filter-list">
                    <?php foreach ($cList as $key => $label): ?>
                        <li><a class="<?= $concern === $key ? 'active' : '' ?>"
                               href="<?= url('shop?concern=' . $key) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="filter-card">
                <h6><i class="bi bi-truck me-2"></i>Free Shipping</h6>
                <div class="free-ship-note"><i class="bi bi-truck me-1"></i> On orders over <?= money((float)setting('free_shipping_min', '2500')) ?></div>
            </div>
        </div>

        <!-- ============ PRODUCT GRID ============ -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h1 class="section-title mb-0" style="font-size: 24px;">
                        <?= $activeCat ? e($activeCat['name']) : ($q !== '' ? 'Search: "' . e($q) . '"' : 'All Products') ?>
                    </h1>
                    <span class="text-muted small"><?= $total ?> product<?= $total == 1 ? '' : 's' ?> found</span>
                </div>
                <form method="get" action="<?= url('shop') ?>" class="d-flex align-items-center gap-2">
                    <?php if ($activeCat): ?><input type="hidden" name="category" value="<?= e($activeCat['slug']) ?>"><?php endif; ?>
                    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                    <?php if ($concern !== ''): ?><input type="hidden" name="concern" value="<?= e($concern) ?>"><?php endif; ?>
                    <label class="small text-muted">Sort:</label>
                    <select name="sort" id="sortSelect" class="form-select sort-select" style="width: 170px;">
                        <option value="latest"     <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                        <option value="price-low"  <?= $sort === 'price-low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price-high" <?= $sort === 'price-high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name"       <?= $sort === 'name' ? 'selected' : '' ?>>Name A-Z</option>
                    </select>
                </form>
            </div>

            <?php if (!$products): ?>
                <div class="text-center py-5">
                    <div class="notfound">
                        <i class="bi bi-search" style="font-size: 60px; color: var(--nura-primary);"></i>
                        <h4 class="mt-3">No products found</h4>
                        <p class="text-muted">Different filters try karein ya saari products browse karein.</p>
                        <a class="btn btn-main" href="<?= url('shop') ?>">View All Products</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($products as $p) include ROOT_PATH . '/pages/_product-card.php'; ?>
                </div>

                <?php if ($lastPage > 1): ?>
                    <nav class="mt-4" aria-label="Shop pages">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $pageNo <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= shop_q(['p' => $pageNo - 1]) ?>">Prev</a>
                            </li>
                            <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                                <li class="page-item <?= $i === $pageNo ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= shop_q(['p' => $i]) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $pageNo >= $lastPage ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= shop_q(['p' => $pageNo + 1]) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
