<?php
require_once 'session_check.php';
require_once 'db.php';

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$error = '';
$success = false;
$validReset = null;

if (empty($token)) {
    $error = "Missing or invalid password reset token.";
} else {
    // Check token validity within 30 minutes
    $stmt = $db->prepare("
        SELECT id, email, role, created_at 
        FROM password_resets 
        WHERE token = ? AND created_at >= (NOW() - INTERVAL 30 MINUTE)
    ");
    if ($stmt) {
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $validReset = $res->fetch_assoc();
        } else {
            $error = "This password reset token is expired or invalid. Please request a new one.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validReset) {
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (strlen($newPass) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($newPass !== $confirmPass) {
        $error = "Passwords do not match. Please re-enter.";
    } else {
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $updStmt = $db->prepare("UPDATE users SET password = ? WHERE email = ? AND role = ?");
        $updStmt->bind_param("sss", $hashed, $validReset['email'], $validReset['role']);
        if ($updStmt->execute()) {
            // Delete token after successful reset
            $delStmt = $db->prepare("DELETE FROM password_resets WHERE token = ?");
            $delStmt->bind_param("s", $token);
            $delStmt->execute();

            $success = true;
        } else {
            $error = "Failed to update password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <style>
        .auth-wrapper { display: flex; align-items: center; justify-content: center; min-height: calc(100vh - 64px); padding: 48px 24px; background: radial-gradient(circle at 15% 20%, rgba(220, 38, 38, 0.08), transparent 32%), var(--bg); }
        .auth-card { width: min(100%, 460px); background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.1); padding: 36px; }
        .auth-header { text-align: center; margin-bottom: 24px; }
        .auth-header h1 { font-size: 1.6rem; font-weight: 800; margin-bottom: 6px; }
        .alert-box { padding: 12px 16px; border-radius: 8px; font-size: 0.88rem; margin-bottom: 20px; line-height: 1.5; }
        .alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.html" class="navbar-brand">
            <div class="logo">🩸</div>
            BloodSync
        </a>
    </nav>

    <div class="auth-wrapper">
        <div class="auth-card animate-in">
            <div class="auth-header">
                <h1>Set New Password</h1>
                <p>Choose a secure password for your account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-box alert-danger">
                    ⚠️ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-box alert-success" style="text-align: center;">
                    <strong style="font-size: 1rem;">✅ Password Updated!</strong><br>
                    Your account password has been changed successfully.<br><br>
                    <a href="login.html?role=<?php echo urlencode($validReset['role']); ?>" class="btn btn-primary" style="display: inline-block; padding: 10px 24px;">Proceed to Sign In</a>
                </div>
            <?php elseif ($validReset): ?>
                <form method="POST" action="reset_password.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label class="form-label">Account</label>
                        <input type="text" class="form-input" value="<?php echo htmlspecialchars($validReset['email'] . ' (' . ucfirst($validReset['role']) . ')'); ?>" disabled style="background: var(--bg); opacity: 0.8;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-input" placeholder="At least 6 characters" minlength="6" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-input" placeholder="Re-type new password" minlength="6" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">Save New Password</button>
                </form>
            <?php else: ?>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="forgot_password.php" class="btn btn-primary" style="display: inline-block; padding: 10px 20px;">Request New Link</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <footer class="bloodsync-footer">
        <div class="bloodsync-footer-pill">
            <span>Made with &#10084;&#65039; by <strong>Vansh</strong></span>
            <span>&middot;</span>
            <a href="https://github.com/Flick-Works" target="_blank" rel="noopener noreferrer">GitHub @Flick-Works</a>
        </div>
    </footer>
</body>
</html>

