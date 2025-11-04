<?php
session_start();

// Ensure BASE_URL is defined
if (!defined('BASE_URL')) {
    define('BASE_URL', '/pet-lost-found/public');
}

// Clear session data
$_SESSION = [];

// If session cookie exists, remove it
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Redirect to home or login
header('Location: ' . BASE_URL . '/login.php');
exit;