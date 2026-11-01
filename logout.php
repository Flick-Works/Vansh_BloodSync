<?php
// ============================================================
// BloodSync — Logout Handler
// ============================================================
require_once 'session_check.php';

// 1. Erase all session variables from memory
$_SESSION = [];

// 2. Delete the session cookie from the client's browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 3. Destroy the session data on the server
session_destroy();

header('Location: index.html');
exit;
?>
