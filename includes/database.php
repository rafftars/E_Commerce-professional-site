<?php
/**
 * CLEAN&FAIRCOS - DATABASE CONNECTION + AUTO-INSTALLER
 * =====================================================
 * Ek hi PDO connection bana kar poori site me reuse hota hai.
 * HAR query prepared statements se hogi (SQL injection safe).
 *
 * AUTO-INSTALL (beginner ke liye khoobsurat cheez!):
 *   MySQL database khali ho (koi table nahi) to PEHLI REQUEST par
 *   schema + demo data database/schema-mysql.php se AUTOMATIC ban
 *   jate hain. phpMyAdmin me kuch import karne ki zaroorat NAHI -
 *   sirf database banao, site kholo, ho gaya!
 *
 * Use:  $row = db()->query('SELECT * FROM products LIMIT 1')->fetch();
 */

if (!defined('NURA')) { http_response_code(403); exit('Direct access not allowed'); }

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors = exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
    ];

    if (DB_DRIVER === 'sqlite') {
        // -------- SQLITE MODE (sirf quick local testing ke liye) --------
        $file  = ROOT_PATH . '/storage/nura_store.sqlite';
        $fresh = !file_exists($file);
        $pdo   = new PDO('sqlite:' . $file, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($fresh) {
            // Pehli dafa file banegi to schema + demo data auto import ho jayega
            $sql = require ROOT_PATH . '/database/schema-sqlite.php';
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
                $pdo->exec($stmt);
            }
        }
    } else {
        // -------- MYSQL MODE (Hostinger live / XAMPP dono) --------
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_database_installed($pdo);
    }

    return $pdo;
}

/**
 * AUTO-INSTALLER: database me agar ek bhi table nahi to schema chala do.
 * (phpMyAdmin import ki zaroorat khatam - beginner-friendly!)
 */
function ensure_database_installed(PDO $pdo): void
{
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if (count($tables) > 0) {
        return; // database pehle se installed hai - kuch nahi karna
    }

    /* Do visitors ek saath pehli baar site kholein to double-install na
       ho - MySQL ka built-in lock use karte hain. */
    $gotLock = $pdo->query("SELECT GET_LOCK('cfcos_install', 30)")->fetchColumn();
    if ($gotLock != 1) {
        return; // lock nahi mila - doosra process abhi install kar raha hai
    }

    try {
        /* Lock milne ke baad dobara check (shayad doosre ne abhi bana diya) */
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (count($tables) > 0) {
            return;
        }

        $sql = require ROOT_PATH . '/database/schema-mysql.php';
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
            $pdo->exec($stmt);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('cfcos_install')");
    }
}
