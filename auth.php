<?php
// ============================================================
// BloodSync — Login Handler with Brute-Force Rate Limiting
// ============================================================
require_once 'session_check.php'; // Applies secure cookie params before session_start

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = trim($_POST['role'] ?? '');

// Rate limiting check (max 5 failed attempts per 5 minutes per IP/session)
$now = time();
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$rateKey = 'login_attempts_' . md5($clientIp);

if (isset($_SESSION[$rateKey])) {
    $attempts = (int)$_SESSION[$rateKey]['count'];
    $firstTime = (int)$_SESSION[$rateKey]['time'];
    
    if ($attempts >= 5 && ($now - $firstTime) < 300) {
        $remainingMin = ceil((300 - ($now - $firstTime)) / 60);
        header("Location: login.html?role=$role&error=" . urlencode("Too many failed attempts. Security lockout active for $remainingMin minute(s)."));
        exit;
    } elseif (($now - $firstTime) >= 300) {
        unset($_SESSION[$rateKey]);
    }
}

require_once 'db.php';

// Find user securely using prepared statement
$stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
$stmt->bind_param("ss", $email, $role);
$stmt->execute();
$result = $stmt->get_result();

$loginFailed = function() use ($rateKey, $now, $role) {
    if (!isset($_SESSION[$rateKey])) {
        $_SESSION[$rateKey] = ['count' => 1, 'time' => $now];
    } else {
        $_SESSION[$rateKey]['count']++;
    }
    header("Location: login.html?role=$role&error=" . urlencode("Invalid credentials. Please check your email and password."));
    exit;
};

if ($result->num_rows === 0) {
    $loginFailed();
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    $loginFailed();
}

// Successful login: clear failed attempts
unset($_SESSION[$rateKey]);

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
