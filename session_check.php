<?php
// ============================================================
// Centralized Session & Security Helper for BloodSync
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    // Harden the session cookie before it is created.
    // HttpOnly  → JavaScript cannot read the cookie (mitigates XSS session theft).
    // SameSite  → Cookie is not sent on cross-site navigations (mitigates CSRF).
    // Secure    → Only sent over HTTPS when the server is running HTTPS.
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Check if user is logged in
function requireLogin($allowed_roles = []) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.html');
        exit;
    }
    
    // Check role if specified
    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        header('Location: index.html');
        exit;
    }
}

// Get current user info
function getCurrentUser() {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['role'] ?? '',
        'phone' => $_SESSION['user_phone'] ?? '',
        'age'   => $_SESSION['user_age'] ?? ''
    ];
}

/**
 * Generate (or retrieve) a CSRF token tied to the current session.
 * The token is created once per session and reused until regenerated.
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Timing-safe comparison of a submitted token against the session token.
 */
function validateCsrfToken($submitted_token) {
    return !empty($_SESSION['csrf_token'])
        && is_string($submitted_token)
        && hash_equals($_SESSION['csrf_token'], $submitted_token);
}

/**
 * Render a hidden CSRF input field for use inside HTML forms.
 */
function csrfField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}
?>
