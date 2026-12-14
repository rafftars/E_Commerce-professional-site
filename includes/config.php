<?php
/**
 * CLEAN&FAIRCOS - CONFIGURATION FILE
 * =====================================================
 * Poori site ki central settings. Direct browser access is file
 * tak blocked hai (.htaccess + index.php guard dono).
 *
 * >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
 *    YE FILE AB LIVE hosting MODE ME SET HAI
 * >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
 *
 * Upload se pehle SIRF NEECHE 3 LINES me apne ASLI hosting
 * values daalein (hPanel -> Databases -> Management se copy):
 *
 *     DB_NAME  ->  u123456789_... wala poori naam
 *     DB_USER  ->  u123456789_... wala poori naam
 *     DB_PASS  ->  apka database password
 *
 * DB_HOST 'localhost' hosting par SAHI hai - change na karein.
 *
 * Local XAMPP par wapas test karne ke liye: neeche DATABASE
 * section me "XAMPP LOCAL MODE" wali 4 commented lines uncomment
 * karein aur LIVE hosting wali 4 lines comment kar dein.
 */

/* SECURITY GUARD: direct browser access (https://site.com/includes/config.php)
   par ye file kuch nahi dikhati - sirf site ka code isko load kar sakta hai. */
if (!defined('NURA')) { http_response_code(403); exit('Direct access not allowed'); }

// ----------------------------------------------------
// 1) ENVIRONMENT
//    'production' = LIVE MODE (errors storage/logs/ me secret
//                   naam wali file me jate hain - screen par nahi)
//    'development' = sirf local XAMPP testing ke liye wapas karein
// ----------------------------------------------------
define('ENVIRONMENT', 'production');

// ----------------------------------------------------
// 2) BASE_URL  (bohat important!)
//    LIVE hosting (domain root): ''            <- AB YEHI DEFAULT
//    Hosting sub-folder me:        '/shop'
//    Local XAMPP (localhost/munem): '/munem'    <- local testing me
// ----------------------------------------------------
$envBase = getenv('NURA_BASE_URL'); // optional override (testing ke liye)
define('BASE_URL', rtrim($envBase !== false ? $envBase : '', '/'));

// ----------------------------------------------------
// 3) DATABASE
//    Default: 'mysql' (hosting live / XAMPP dono) - phpMyAdmin
//    me database/nura_store.sql import karein.
//
//    'sqlite' option sirf quick testing ke liye hai (koi MySQL
//    setup nahi chahiye) - data file: storage/nura_store.sqlite
// ----------------------------------------------------
define('DB_DRIVER', getenv('NURA_DB_DRIVER') ?: 'mysql');   // 'mysql' ya 'sqlite'

// =====================================================
// >>> LIVE hosting MODE - SIRF IN 3 LINES ME ASLI VALUES <<<
// hPanel -> Databases -> Management -> apne database ke
// details copy kar ke yahan paste karein (prefix u123456789_
// hosting khud lagata hai - POORA naam likhein):
// =====================================================
define('DB_HOST', 'localhost');
define('DB_NAME', '');       // <<< APNA DATABASE NAME
define('DB_USER', '');              // <<< APNA DATABASE USER
define('DB_PASS', '');    // <<< APNA DATABASE PASSWORD

// =====================================================
// XAMPP LOCAL MODE (wapas local testing ke liye):
// neeche 4 lines UNCOMMENT karein aur upar wali LIVE wali
// 4 lines COMMENT kar dein.
// =====================================================
 define('DB_HOST', '127.0.0.1');
 define('DB_NAME', 'nura_store');
 define('DB_USER', 'root');        // XAMPP default user
define('DB_PASS', '');            // XAMPP default password khali

// ----------------------------------------------------
// 4) PATHS (change na karein)
//    Site ka poora folder public_html jaisa hi hai - assets aur
//    uploads ab root par hain (koi alag public/ folder nahi).
// ----------------------------------------------------
define('ROOT_PATH',   dirname(__DIR__));            // .../munem (ya public_html)
define('PUBLIC_PATH', ROOT_PATH);                   // root hi public hai
define('UPLOAD_PATH', ROOT_PATH . '/uploads');      // .../uploads

// ----------------------------------------------------
// 5) SITE BASICS (baqi settings Admin Panel -> Settings se
//    change hoti hain, wo database me save hoti hain)
// ----------------------------------------------------
define('SITE_NAME', 'Clean&FairCos');
define('CURRENCY',  'Rs. ');

// ----------------------------------------------------
// 6) TIMEZONE
// ----------------------------------------------------
date_default_timezone_set('Asia/Karachi');

// ----------------------------------------------------
// 7) ERROR REPORTING (environment ke hisab se)
// ----------------------------------------------------
if (ENVIRONMENT === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');

    /* Error log ka naam SECRET banaya jata hai (hacker guess na kar
       sake). Naam pehli dafa ban kar storage/logs/log-key.php me
       save hota hai - File Manager me wahan se dekh sakte hain. */
    if (!is_dir(ROOT_PATH . '/storage/logs')) {
        @mkdir(ROOT_PATH . '/storage/logs', 0755, true);
    }
    $logKeyFile = ROOT_PATH . '/storage/logs/log-key.php';
    if (is_file($logKeyFile)) {
        $logKey = include $logKeyFile;
    } else {
        $logKey = bin2hex(random_bytes(8));
        @file_put_contents($logKeyFile, "<?php return '" . $logKey . "';\n");
    }
    ini_set('error_log', ROOT_PATH . '/storage/logs/error-' . $logKey . '.log');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
