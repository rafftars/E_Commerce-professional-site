<?php
/**
 * =====================================================
 *  CLEAN&FAIRCOS - MAIN FILE (SIRF YE EK FILE SAB CHALATI HAI)
 * =====================================================
 *
 * BEGINNER GUIDE - YE FILE KAISE KAAM KARTI HAI:
 *
 *   Website ke saare URLs is shakal ke hain:
 *       https://apkasite.com/?page=shop
 *       https://apkasite.com/?page=product&slug=rice-serum
 *       https://apkasite.com/?page=admin
 *
 *   Neeche wali $pages list batati hai kaunsa 'page' kaunsi
 *   PHP file kholta hai. Naya page add karna ho to bas:
 *       1) pages/ folder me file banao
 *       2) neeche list me 1 line add karo
 *   BAS - na koi framework, na koi htaccess, na server setting!
 *
 *   SECURITY (koi hacker kuch nahi kar sakta):
 *       - $pages ek WHITELIST hai: sirf upar likhi hui files
 *         khul sakti hain - URL me jo bhi likho, sirf ye list
 *         check hoti hai (folder traversal / file injection
 *         possible hi nahi)
 *       - HAR POST form par CSRF token check hota hai
 *       - baqi security har page ke andar khud hai
 *         (login checks, prepared statements, escaping)
 * =====================================================
 */

/* PHP 8.0+ chahiye (Hostinger par hPanel se 8.1/8.2 select karein) */
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    exit('Clean&FairCos requires PHP 8.0+ (Hostinger: hPanel -> PHP Configuration -> 8.1)');
}

/* Ye constant batata hai ke file system me se aayi request (security guard) */
define('NURA', true);

/* ---------- 1) CONFIG + CORE FILES LOAD KARO ---------- */
require_once __DIR__ . '/includes/config.php';
require_once ROOT_PATH . '/includes/database.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';

/* ---------- 2) SECURE SESSION START ----------
   httponly (JavaScript cookies nahi parh sakta), samesite (CSRF extra layer),
   secure flag HTTPS par automatic on ho jata hai. */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['SERVER_PORT'] ?? '') == '443'),
    ]);
    session_start();
}

/* ---------- 3) SECURITY HEADERS ---------- */
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* ---------- 4) PAGE WHITELIST (URL -> FILE MAP) ----------
   Yahan har page ki 1 line hai. $page URL se aata hai:
   /?page=shop   ->   $page = 'shop'   ->   pages/shop.php */
$pages = [

    /* -------- STOREFRONT (customer wale pages) -------- */
    'home'            => 'pages/home.php',            // https://site.com/
    'shop'            => 'pages/shop.php',            // /?page=shop
    'product'         => 'pages/product.php',         // /?page=product&slug=xyz
    'category'        => 'pages/category.php',        // /?page=category&slug=xyz
    'cart'            => 'pages/cart.php',
    'checkout'        => 'pages/checkout.php',
    'order-success'   => 'pages/order-success.php',   // /?page=order-success&order=NSxxx
    'track-order'     => 'pages/track-order.php',
    'contact'         => 'pages/contact.php',
    'about'           => 'pages/about.php',
    'login'           => 'pages/login.php',
    'register'        => 'pages/register.php',
    'logout'          => 'pages/logout.php',
    'my-account'      => 'pages/my-account.php',
    'receipt'         => 'pages/receipt.php',         // /?page=receipt&orderNo=NSxxx
    'payment-receipt' => 'pages/payment-receipt-file.php', // receipt image (owner/admin only)

    /* -------- ADMIN PANEL (har page khud login check karta hai) -------- */
    'admin'                => 'admin/index.php',       // /?page=admin
    'admin/login'          => 'admin/login.php',
    'admin/logout'         => 'admin/logout.php',
    'admin/products'       => 'admin/products.php',
    'admin/products/new'   => 'admin/product-form.php',
    'admin/products/edit'  => 'admin/product-form.php', // &id=5
    'admin/categories'     => 'admin/categories.php',
    'admin/banners'        => 'admin/banners.php',
    'admin/orders'         => 'admin/orders.php',
    'admin/order-view'     => 'admin/order-view.php',   // &id=5
    'admin/payments'       => 'admin/payments.php',
    'admin/customers'      => 'admin/customers.php',
    'admin/reviews'        => 'admin/reviews.php',
    'admin/messages'       => 'admin/messages.php',
    'admin/settings'       => 'admin/settings.php',
];

/* ---------- 5) KAUNSA PAGE MANGA GAYA? ---------- */
$page = trim((string)($_GET['page'] ?? 'home'));
if ($page === '' || $page === 'index' || $page === 'index.php') {
    $page = 'home';
}

/* ---------- 6) CSRF CHECK (HAR POST FORM PAR) ----------
   Har form me csrf_field() hidden token hota hai. Token na mile
   ya galat ho to request reject (hacker attack yahin ruk jata hai). */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !verify_csrf()) {
    flash('error', 'Security token mismatch. Page refresh kar ke dobara try karein.');
    redirect('?page=' . urlencode($page), 419);   // 419 = token expired/mismatch
}

/* ---------- 7) PAGE KHOL DO (ya 404) ---------- */
if (isset($pages[$page]) && is_file(ROOT_PATH . '/' . $pages[$page])) {

    /* Pages ke andar use hone wale helper variables:
       $nuraRoutePath = 'product/rice-serum' jaisa path (canonical/SEO +
       product-form ke new/edit detect ke liye) */
    $nuraRoutePath = $page;
    foreach (['slug', 'orderNo', 'id'] as $paramKey) {
        if (isset($_GET[$paramKey]) && $_GET[$paramKey] !== '') {
            $nuraRoutePath = $page . '/' . $_GET[$paramKey];
            break;
        }
    }

    require ROOT_PATH . '/' . $pages[$page];
} else {
    /* Whitelist me nahi hai = aisi page exist hi nahi karti -> proper 404 */
    http_response_code(404);
    require ROOT_PATH . '/pages/404.php';
}
