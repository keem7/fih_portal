<?php
require_once __DIR__ . '/config/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    try {
        log_activity($pdo, (int) $_SESSION['user_id'], 'logout', 'user', (int) $_SESSION['user_id'], 'Member signed out');
    } catch (Throwable $e) {
        // Logging must not block logout
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: ' . BASE_URL . '/login.php');
exit;
