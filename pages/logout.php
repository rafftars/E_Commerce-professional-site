<?php
/**
 * CLEAN&FAIRCOS - LOGOUT  (/logout)
 * Customer aur admin dono ke liye - session destroy.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$wasAdmin = isset($_SESSION['admin_id']);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

flash('success', 'You have been logged out. Phir milenge!');
redirect($wasAdmin ? 'admin/login' : '');
