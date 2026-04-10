<?php
/**
 * includes/auth.php
 * Authentication guard - MUST be included at top of every protected page
 */

// 1. Secure Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// 2. 🔒 AUTHENTICATION GUARD - Redirect if NOT logged in
if (!isset($_SESSION['user_id'])) {
    // Clear any partial session data
    session_unset();
    session_destroy();
    
    // Redirect to login
    header('Location: modules/auth/login.php');
    exit(); // CRITICAL: Stop script execution
}

// 3. Role-Based Access Control
function requireRole($allowed_roles) {
    $current_role = $_SESSION['role'] ?? '';
    $allowed = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    
    if (!in_array($current_role, $allowed, true)) {
        http_response_code(403);
        die('🚫 Access Denied: Insufficient permissions.');
    }
}

// 4. CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfField() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

function verifyCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('🚫 Invalid security token.');
        }
    }
}

function setFlash($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}
?>
