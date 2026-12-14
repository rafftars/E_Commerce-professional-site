<?php
/**
 * CLEAN&FAIRCOS - HELPER FUNCTIONS
 * =====================================================
 * Chhote reusable helpers: URLs, escaping, CSRF, flash messages,
 * cart, settings, image upload, slugs waghera.
 * Simple functions - koi classes/framework nahi.
 */

if (!defined('NURA')) { http_response_code(403); exit('Direct access not allowed'); }

/* =====================================================
   URL HELPERS
   Saare links "?page=xyz" shakal ke hain jo HAR hosting par
   (bina kisi htaccess/rewrite ke) seedha chalte hain.
   BASE_URL wapas local sub-folder testing me bhi kaam karta hai.
   ===================================================== */

/**
 * Link banao. Examples:
 *   url('shop')                  ->  /?page=shop
 *   url('product/rice-serum')    ->  /?page=product&slug=rice-serum
 *   url('admin/products')        ->  /?page=admin/products
 *   url('shop?sort=new')         ->  /?page=shop&sort=new
 */
function url(string $path = ''): string
{
    $path = trim(ltrim($path, '/'));
    if ($path === '') {
        return BASE_URL . '/';          // home page
    }

    /* Dynamic pages: pehla hissa page ban jata hai, doosra param */
    $dynamic = [
        '~^product/([^/]+)$~'             => ['product', 'slug'],
        '~^category/([^/]+)$~'            => ['category', 'slug'],
        '~^receipt/([^/]+)$~'             => ['receipt', 'orderNo'],
        '~^payment-receipt/([^/]+)$~'     => ['payment-receipt', 'id'],
        '~^admin/products/edit/([^/]+)$~' => ['admin/products/edit', 'id'],
        '~^admin/orders/([^/]+)$~'        => ['admin/order-view', 'id'],
    ];
    foreach ($dynamic as $regex => [$pageName, $param]) {
        if (preg_match($regex, $path, $m)) {
            return BASE_URL . '/?page=' . $pageName . '&' . $param . '=' . rawurlencode($m[1]);
        }
    }

    /* Path ke andar pehle se query ho (e.g. 'shop?sort=new') */
    if (strpos($path, '?') !== false) {
        [$p, $q] = explode('?', $path, 2);
        return BASE_URL . '/?page=' . $p . '&' . $q;
    }

    return BASE_URL . '/?page=' . $path;
}

function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

function upload_url(?string $path): string
{
    return $path ? (BASE_URL . '/uploads/' . ltrim($path, '/')) : '';
}

/** Product/category image na ho to default placeholder (broken image kabhi na dikhe) */
function image_or_default(?string $path): string
{
    return $path ? upload_url($path) : asset('images/product-default.jpg');
}

/** Full URL (scheme + host ke saath) - SEO canonical / OG tags ke liye */
function full_url(string $path = ''): string
{
    $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . ($path !== '' && $path[0] === '/' ? $path : url($path));
}

/* =====================================================
   OUTPUT & REDIRECT
   ===================================================== */

/** HTML escaping - har output par use karein (XSS safe) */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirect karo. 'shop' do to /?page=shop banta hai, poora URL ho to waisa hi */
function redirect(string $path, int $status = 302): never
{
    if (preg_match('~^https?://~i', $path)) {
        $loc = $path;                          // poora URL (https://...)
    } elseif ($path !== '' && $path[0] === '?') {
        $loc = BASE_URL . '/' . $path;         // '?page=xyz' query shakal
    } else {
        $loc = url($path);                     // normal page path
    }
    header('Location: ' . $loc, true, $status);
    exit;
}

/** Raw location par redirect (full URL/path ho to) */
function redirect_raw(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/* =====================================================
   CSRF PROTECTION
   Har form me csrf_field() likha hota hai aur index.php har
   POST request ka token centrally verify karta hai.
   ===================================================== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/* =====================================================
   FLASH MESSAGES (one-time success/error messages)
   ===================================================== */

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/** Bootstrap alert bana kar print karta hai (header.php me use hota hai) */
function show_flashes(): void
{
    foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $color) {
        $msg = flash($key);
        if ($msg !== null) {
            echo '<div class="alert alert-' . $color . ' alert-dismissible fade show shadow-sm" role="alert">'
               . e($msg)
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        }
    }
}

/* =====================================================
   MISC HELPERS
   ===================================================== */

/** Price format: Rs. 1,250 */
function money(float|int|string|null $amount): string
{
    return CURRENCY . number_format((float)$amount);
}

/** SEO friendly slug: "Korean Black Rice Face Wash" -> "korean-black-rice-face-wash" */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('~[^a-z0-9]+~', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'product';
}

/** Unique slug banata hai (product/category dono ke liye) */
function unique_slug(string $slug, string $table, int $ignoreId = 0): string
{
    $slug   = slugify($slug);
    $base   = $slug;
    $number = 2;
    while (true) {
        $st = db()->prepare("SELECT id FROM {$table} WHERE slug = ? AND id != ? LIMIT 1");
        $st->execute([$slug, $ignoreId]);
        if (!$st->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $number++;
    }
}

/** Order number: NS + date + random (e.g. NS260712-3FA9) */
function generate_order_no(): string
{
    return 'NS' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/* =====================================================
   SETTINGS (admin panel se editable, database me saved)
   ===================================================== */

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT skey, svalue FROM settings') as $row) {
                $cache[$row['skey']] = $row['svalue'];
            }
        } catch (Throwable $e) {
            // Database abhi ready nahi (setup phase) - defaults use honge
        }
    }
    return $cache[$key] ?? $default;
}

/** Checkout cities list (comma separated setting) */
function setting_cities(): array
{
    $raw = setting('cities', 'Lahore, Karachi, Islamabad, Rawalpindi, Faisalabad, Multan, Peshawar, Quetta, Sialkot, Gujranwala, Hyderabad, Sukkur');
    $list = array_values(array_filter(array_map('trim', explode(',', $raw))));
    return $list ?: ['Lahore'];
}

/* =====================================================
   CATEGORIES (navbar dropdown + home tiles)
   ===================================================== */

function all_categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $cache = db()->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache;
}

function find_category_by_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM categories WHERE slug = ? AND is_active = 1 LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

/* =====================================================
   PRODUCT PRICE HELPERS
   ===================================================== */

/** Sale price ho to wo, warna normal price (prices HAMESHA DB se aati hain) */
function effective_price(array $product): float
{
    $sale = (float)($product['sale_price'] ?? 0);
    return $sale > 0 ? $sale : (float)$product['price'];
}

/** Discount % (card badge ke liye) */
function discount_percent(array $product): int
{
    $price = (float)$product['price'];
    $sale  = (float)($product['sale_price'] ?? 0);
    if ($sale > 0 && $price > 0 && $sale < $price) {
        return (int)round((($price - $sale) / $price) * 100);
    }
    return 0;
}

/* =====================================================
   CART (session based: [product_id => qty])
   Prices/stock HAMESHA database se fresh read hoti hain -
   browser se aayi hui price kabhi trust nahi ki jati (security).
   ===================================================== */

function cart_items(): array
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return [];
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $ids = array_filter($ids, fn($id) => $id > 0);
    if (!$ids) {
        $_SESSION['cart'] = [];
        return [];
    }

    $in = implode(',', $ids);
    $rows = db()->query("SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
                         FROM products p
                         LEFT JOIN categories c ON c.id = p.category_id
                         WHERE p.id IN ($in) AND p.is_active = 1")->fetchAll();

    $items = [];
    foreach ($rows as $row) {
        $pid = (int)$row['id'];
        $qty = max(1, (int)($_SESSION['cart'][$pid] ?? 1));
        $qty = min($qty, max(0, (int)$row['stock']));      // stock se zyada na ho
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);                 // stock khatam -> cart se hatao
            continue;
        }
        $row['qty']       = $qty;
        $row['line_total'] = effective_price($row) * $qty;
        $items[$pid]      = $row;
    }
    return $items;
}

function cart_count(): int
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += (int)$item['qty'];
    }
    return $count;
}

function cart_subtotal(): float
{
    $sum = 0.0;
    foreach (cart_items() as $item) {
        $sum += (float)$item['line_total'];
    }
    return $sum;
}

/** Shipping: flat fee, threshold se upar free (settings se) */
function shipping_fee(float $subtotal): float
{
    if ($subtotal <= 0) return 0.0;
    $flat    = (float)setting('shipping_flat', '150');
    $freeMin = (float)setting('free_shipping_min', '2500');
    return $subtotal >= $freeMin ? 0.0 : $flat;
}

/* =====================================================
   SECURE IMAGE UPLOAD (product/category/banner images)
   - sirf jpg/png/webp/gif allow
   - max 3MB
   - random naam (user ka original filename kabhi use nahi hota)
   ===================================================== */

function save_uploaded_image(string $field, string $folder, array &$errors = []): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null; // optional upload - koi file nahi aayi
    }
    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload failed (code ' . (int)$file['error'] . '). Dobara try karein.';
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        $errors[] = 'Image 3MB se choti honi chahiye.';
        return null;
    }

    // MIME check (sirf asli images) - extension par trust nahi
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $map = [
        'image/jpeg'  => 'jpg',
        'image/png'   => 'png',
        'image/webp'  => 'webp',
        'image/gif'   => 'gif',
    ];
    if (!isset($map[$mime])) {
        $errors[] = 'Sirf JPG, PNG, WEBP ya GIF image allowed hai.';
        return null;
    }

    $ext      = $map[$mime];
    $newName  = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dir      = UPLOAD_PATH . '/' . trim($folder, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        ensure_folder_guard($dir);
    }

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $newName)) {
        $errors[] = 'File save nahi ho saki. Folder permission check karein.';
        return null;
    }
    return trim($folder, '/') . '/' . $newName; // relative path (uploads/ ke andar)
}

/** Folder me chhoti guard file - directory listing kabhi nahi khulti */
function ensure_folder_guard(string $dir): void
{
    $guard = $dir . '/index.php';
    if (!is_file($guard)) {
        @file_put_contents($guard, "<?php http_response_code(403); exit('Forbidden');\n");
    }
}

/* =====================================================
   PAYMENT RECEIPT STORAGE (SUPER SECURE)
   Receipt (customer ki bank slip) ek NORMAL image ki tarah save
   NAHI hoti - wo ek ".php" guard-file banti hai:

       <?php http_response_code(403); exit('Forbidden');
       __HALT_COMPILER();
       <yahan image ka binary data>

   Direct URL /uploads/receipts/r-xxx.php kholne par PHP guard
   foran chal jata hai -> browser ko sirf "Forbidden" milta hai,
   image KABHI nahi dikhti. __HALT_COMPILER() ka matlab: PHP uske
   BAAD ka data kabhi parse/execute hi nahi karta (image bytes
   kahin bhi ho, parse error ka koi risk nahi).

   Image sirf /?page=payment-receipt&id=X route se dikhti hai jo
   khud check karta hai: sirf ADMIN ya ORDER KA OWNER.
   ===================================================== */

/** Receipt guard-file ka fixed PHP prefix (serve ke waqt strip hota hai) */
function receipt_guard_prefix(): string
{
    return "<?php http_response_code(403); exit('Forbidden'); __HALT_COMPILER();";
}

/** Receipt upload -> guard-file bana kar path return karta hai */
function save_receipt_file(string $field, array &$errors = []): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload failed (code ' . (int)$file['error'] . '). Dobara try karein.';
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        $errors[] = 'Image 3MB se choti honi chahiye.';
        return null;
    }

    // MIME check (sirf asli images) - extension par trust nahi
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($map[$mime])) {
        $errors[] = 'Sirf JPG, PNG, WEBP ya GIF image allowed hai.';
        return null;
    }

    $dir = UPLOAD_PATH . '/receipts';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    ensure_folder_guard($dir);

    $newName = 'r-' . date('Ymd') . '-' . bin2hex(random_bytes(16)) . '.php';
    $bytes   = file_get_contents($file['tmp_name']);
    if ($bytes === false) {
        $errors[] = 'File read nahi ho saki. Dobara try karein.';
        return null;
    }
    if (@file_put_contents($dir . '/' . $newName, receipt_guard_prefix() . $bytes) === false) {
        $errors[] = 'File save nahi ho saki. Folder permission check karein.';
        return null;
    }
    return 'receipts/' . $newName;
}

/** Purani uploaded file delete (replace/delete ke waqt) */
function delete_upload(?string $relativePath): void
{
    if (!$relativePath) return;
    $path = UPLOAD_PATH . '/' . basename(dirname($relativePath)) . '/' . basename($relativePath);
    if (is_file($path)) {
        @unlink($path);
    }
}

/* =====================================================
   HERO BANNERS (home page slider - admin se manage hota hai)
   ===================================================== */

/**
 * banners table ensure karo (purani DB import par bhi kaam kare).
 * Agar table mojood hai to kuch nahi hota, warna bana deta hai
 * aur default 3 banners seed kar deta hai.
 */
function ensure_banners_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    $driver = DB_DRIVER;
    if ($driver === 'sqlite') {
        db()->exec("CREATE TABLE IF NOT EXISTS banners (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            subtitle TEXT,
            button_text TEXT,
            button_link TEXT,
            image TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
    } else {
        db()->exec("CREATE TABLE IF NOT EXISTS banners (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(150) NOT NULL,
            subtitle VARCHAR(255) DEFAULT NULL,
            button_text VARCHAR(60) DEFAULT NULL,
            button_link VARCHAR(255) DEFAULT NULL,
            image VARCHAR(255) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /* Table khali ho to default banners seed karo */
    $count = (int)db()->query('SELECT COUNT(*) FROM banners')->fetchColumn();
    if ($count === 0) {
        db()->exec("INSERT INTO banners (title, subtitle, button_text, button_link, image, sort_order, is_active) VALUES
            ('Pure Beauty,\nNaturally Yours', 'Korean-inspired skincare made with rice extract, vitamin C and love - for Pakistani skin.', 'Shop Now', 'shop', 'assets/images/banners/banner-1.jpg', 1, 1),
            ('The Rice Glow\nSeries is Here', 'Glass-skin secrets from Korea - serums, creams and cleansers powered by black rice.', 'Discover Serums', 'category/serums', 'assets/images/banners/banner-2.jpg', 2, 1),
            ('11.11 Sale\nFlat 15% OFF', 'Limited time deal on bestsellers. Free shipping on orders over Rs. 2,500.', 'Grab the Deals', 'shop', 'assets/images/banners/banner-3.jpg', 3, 1)");
    }
}

/** Active hero banners (sort order ke hisaab se) */
function hero_banners(): array
{
    ensure_banners_table();
    return db()->query(
        'SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
}

/** Har saare banners (admin list ke liye) */
function all_banners(): array
{
    ensure_banners_table();
    return db()->query(
        'SELECT * FROM banners ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
}

/**
 * Banner image URL. Do qism ki paths:
 *   'assets/images/banners/banner-1.jpg' -> built-in default (public/assets/...)
 *   'banners/xyz.jpg'             -> admin uploaded (uploads/banners/...)
 */
function banner_image_url(string $path): string
{
    if (strpos($path, 'assets/') === 0) {
        return asset(substr($path, strlen('assets/')));
    }
    return upload_url($path);
}

/** Banner button link: relative route ('shop'), ya poora URL, dono chalega (RAW - caller e() karega) */
function banner_link_url(?string $link): string
{
    $link = trim((string)$link);
    if ($link === '') {
        return url('shop');
    }
    if (preg_match('~^https?://~i', $link) || $link[0] === '/') {
        return $link;
    }
    return url($link);
}

/* =====================================================
   REVIEWS & RATINGS
   - Customer product page se review + star rating de sakta hai
   - Admin apni taraf se bhi review add kar sakta hai (source='admin')
   - Admin approve/hide/delete kar sakta hai (status column)
   ===================================================== */

/**
 * reviews table ensure karo (purani DB import par bhi kaam kare).
 */
function ensure_reviews_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    if (DB_DRIVER === 'sqlite') {
        db()->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER NOT NULL,
            user_id INTEGER,
            reviewer_name TEXT NOT NULL,
            email TEXT,
            rating INTEGER NOT NULL DEFAULT 5,
            title TEXT,
            comment TEXT NOT NULL,
            source TEXT NOT NULL DEFAULT 'customer',
            is_verified INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'approved',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        db()->exec('CREATE INDEX IF NOT EXISTS idx_reviews_product ON reviews (product_id)');
    } else {
        db()->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED DEFAULT NULL,
            reviewer_name VARCHAR(100) NOT NULL,
            email VARCHAR(150) DEFAULT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            title VARCHAR(150) DEFAULT NULL,
            comment TEXT NOT NULL,
            source VARCHAR(20) NOT NULL DEFAULT 'customer',
            is_verified TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'approved',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_reviews_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

/** Star icons HTML (avg rating ke hisaab se full/half/empty) */
function stars_html(float $rating, string $extraClass = ''): string
{
    $rating = max(0, min(5, $rating));
    $out = '<span class="stars' . ($extraClass !== '' ? ' ' . $extraClass : '') . '" aria-label="' . round($rating, 1) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) {
            $cls = 'bi-star-fill';
        } elseif ($rating >= $i - 0.75) {
            $cls = 'bi-star-half';
        } else {
            $cls = 'bi-star';
        }
        $out .= '<i class="bi ' . $cls . '"></i>';
    }
    return $out . '</span>';
}

/**
 * Product ki average rating + approved review count.
 * Pehli call par SAB products ka aggregate EK query se load hota hai
 * (chhoti catalog = best), phir static cache se milta hai.
 * Return: ['avg' => float, 'count' => int]
 */
function product_rating(int $productId): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            ensure_reviews_table();
            $rows = db()->query(
                "SELECT product_id, AVG(rating) AS avg_r, COUNT(*) AS cnt
                 FROM reviews WHERE status = 'approved' GROUP BY product_id"
            )->fetchAll();
            foreach ($rows as $r) {
                $cache[(int)$r['product_id']] = ['avg' => (float)$r['avg_r'], 'count' => (int)$r['cnt']];
            }
        } catch (Throwable $e) {
            $cache = []; // table abhi ready nahi
        }
    }
    return $cache[$productId] ?? ['avg' => 0.0, 'count' => 0];
}

/** Product ke approved reviews (naye pehle) */
function product_reviews(int $productId): array
{
    ensure_reviews_table();
    $st = db()->prepare(
        "SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC, id DESC"
    );
    $st->execute([$productId]);
    return $st->fetchAll();
}

/** Rating distribution (5 -> 1) review summary bars ke liye */
function review_distribution(int $productId): array
{
    ensure_reviews_table();
    $st = db()->prepare(
        "SELECT rating, COUNT(*) AS c FROM reviews
         WHERE product_id = ? AND status = 'approved' GROUP BY rating"
    );
    $st->execute([$productId]);
    $map = [];
    foreach ($st->fetchAll() as $r) {
        $map[(int)$r['rating']] = (int)$r['c'];
    }
    $dist = [];
    for ($i = 5; $i >= 1; $i--) {
        $dist[$i] = $map[$i] ?? 0;
    }
    return $dist;
}

/** Kya is user ne ye product order kiya tha? (Verified Purchase badge) */
function is_verified_purchase(int $userId, int $productId): bool
{
    $st = db()->prepare(
        "SELECT oi.id FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         WHERE o.user_id = ? AND oi.product_id = ? AND o.order_status != 'cancelled'
         LIMIT 1"
    );
    $st->execute([$userId, $productId]);
    return (bool)$st->fetch();
}
