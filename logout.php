<?php
/**
 * File: logout.php
 * Purpose: Securely terminates the user's session via POST + CSRF validation.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    try {
        $pdo = get_db('auth');
        log_audit($pdo, (int)$_SESSION['user_id'], (string)$_SESSION['role'], 'LOGOUT', 'Users', (int)$_SESSION['user_id'], 'User signed out');
    } catch (Throwable $ex) {
        // Ignore audit failure during logout
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

session_start();
set_flash('info', 'You have been signed out safely.');
redirect('login.php');
