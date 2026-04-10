<?php
/**
 * modules/auth/logout.php
 * Complete session destruction
 */

// Start session to access it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Unset all session variables
$_SESSION = array();

// 2. Delete session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Destroy the session
session_destroy();

// 4. Redirect to login (absolute path from root)
header('Location: ../../modules/auth/login.php?logged_out=1');
exit();
?>