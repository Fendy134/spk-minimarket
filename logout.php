<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    logActivity($pdo, 'LOGOUT', 'Logout berhasil');
}

$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
