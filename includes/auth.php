<?php
/**
 * CLEAN&FAIRCOS - AUTHENTICATION & AUTHORIZATION
 * =====================================================
 * - Customer login  -> $_SESSION['user_id']
 * - Admin login     -> $_SESSION['admin_id']  (separate session keys)
 * - require_login() / require_admin() HAR protected page par call hote hain.
 *
 * IMPORTANT: URL hiding sirf pehli layer hai - asli security yehi
 * server-side checks hain jo har request par dobara verify hote hain.
 */

if (!defined('NURA')) { http_response_code(403); exit('Direct access not allowed'); }

/* ---------------- CUSTOMER ---------------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, name, email, phone, role, is_active FROM users WHERE id = ? LIMIT 1');
            $st->execute([(int)$_SESSION['user_id']]);
            $row = $st->fetch();
            if ($row && (int)$row['is_active'] === 1 && $row['role'] === 'customer') {
                $user = $row;
            } else {
                unset($_SESSION['user_id']); // invalid/deactivated session
            }
        }
    }
    return $user;
}

/** Login zaroori page ke liye - na ho to /login par redirect */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please login to continue.');
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null; // login ke baad wahan wapas
        redirect('login');
    }
    return $user;
}

/* ---------------- ADMIN ---------------- */

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $admin = null;
        if (!empty($_SESSION['admin_id'])) {
            $st = db()->prepare("SELECT id, name, email, username, role FROM users WHERE id = ? AND role = 'admin' AND is_active = 1 LIMIT 1");
            $st->execute([(int)$_SESSION['admin_id']]);
            $row = $st->fetch();
            if ($row) {
                $admin = $row;
            } else {
                unset($_SESSION['admin_id']); // session valid nahi - foran saaf
            }
        }
    }
    return $admin;
}

/** HAR admin page/action ki pehli line: require_admin();
 *  Bina login /admin/* kholo ge to seedha /admin/login par redirect. */
function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        flash('error', 'Admin login required. Please login first.');
        redirect('admin/login');
    }
    return $admin;
}

/** Customer login (email YA username dono chalta hai) */
function login_customer(string $identity, string $password): bool
{
    $st = db()->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "customer" LIMIT 1');
    $st->execute([$identity, $identity]);
    $user = $st->fetch();

    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password'])) {
        session_regenerate_id(true); // session fixation se bachao
        $_SESSION['user_id'] = (int)$user['id'];
        return true;
    }
    return false;
}

/** Admin login (sirf role='admin' users) */
function login_admin(string $identity, string $password): bool
{
    $st = db()->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) AND role = 'admin' LIMIT 1");
    $st->execute([$identity, $identity]);
    $user = $st->fetch();

    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']   = (int)$user['id'];
        $_SESSION['admin_name'] = $user['name'];
        return true;
    }
    return false;
}

/* ---------------- LOGIN THROTTLING ----------------
   15 minute ke andar 5 se zyada attempts ho to 10 minute ka lock. */

function is_login_locked(string $identity): bool
{
    $ip     = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $cutoff = date('Y-m-d H:i:s', time() - (15 * 60));
    $st = db()->prepare('SELECT MAX(attempted_at) AS last_time FROM login_attempts
                         WHERE (identity = ? OR ip = ?) AND attempted_at > ?');
    $st->execute([$identity, $ip, $cutoff]);
    $last = $st->fetch()['last_time'] ?? null;
    if (!$last) return false;

    $countSt = db()->prepare('SELECT COUNT(*) AS c FROM login_attempts
                              WHERE (identity = ? OR ip = ?) AND attempted_at > ?');
    $countSt->execute([$identity, $ip, $cutoff]);
    if ((int)$countSt->fetch()['c'] >= 5) {
        // 5 failed attempts ke baad 10 minute lock (last attempt se)
        return strtotime($last) > (time() - (10 * 60));
    }
    return false;
}

function record_login_attempt(string $identity): void
{
    $st = db()->prepare('INSERT INTO login_attempts (identity, ip, attempted_at) VALUES (?, ?, ?)');
    $st->execute([$identity, $_SERVER['REMOTE_ADDR'] ?? 'unknown', date('Y-m-d H:i:s')]);
}

function clear_login_attempts(string $identity): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $st = db()->prepare('DELETE FROM login_attempts WHERE identity = ? OR ip = ?');
    $st->execute([$identity, $ip]);
}
