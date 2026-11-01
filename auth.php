<?php
// ============================================================
// BloodSync — Login Handler
// ============================================================
require_once 'session_check.php'; // Applies secure cookie params before session_start

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = trim($_POST['role'] ?? '');

require_once 'db.php';

// Find user securely using prepared statement
$stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
$stmt->bind_param("ss", $email, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Generic message — do NOT reveal whether the email or the role is wrong
    // (prevents account enumeration)
    header("Location: login.html?role=$role&error=" . urlencode("Invalid credentials. Please check your email and password."));
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    header("Location: login.html?role=$role&error=" . urlencode("Invalid credentials. Please check your email and password."));
    exit;
}

// Regenerate session ID on privilege escalation to prevent session fixation attacks
session_regenerate_id(true);

// Set session
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_phone'] = $user['phone'];
$_SESSION['user_age']   = $user['age'] ?? '';
$_SESSION['role']       = $user['role'];

// Generate CSRF token for the new authenticated session
generateCsrfToken();

// Redirect based on role
switch ($user['role']) {
    case 'user':     header('Location: user.php');     break;
    case 'hospital': header('Location: hospital.php'); break;
    case 'bank':     header('Location: bank.php');     break;
    default:         header('Location: index.html');
}
exit;
?>
