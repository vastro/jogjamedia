<?php
/** Keluar dari sesi admin. */
require_once __DIR__ . '/../includes/fungsi.php';

session_start_aman();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
redirect(u('admin/login.php'));
