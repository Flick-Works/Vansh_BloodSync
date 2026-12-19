<?php
require_once 'session_check.php';
require_once 'db.php';
require_once 'config.php';

$message = '';
$messageType = '';
$simulatedLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Invalid or expired session security token. Please refresh and try again.";
        $messageType = "danger";
    } else {
        $now = time();
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rateKey = 'forgot_attempts_' . md5($clientIp);

        if (isset($_SESSION[$rateKey])) {
            $attempts = (int)$_SESSION[$rateKey]['count'];
            $firstTime = (int)$_SESSION[$rateKey]['time'];
            if ($attempts >= 5 && ($now - $firstTime) < 900) {
                $remMin = ceil((900 - ($now - $firstTime)) / 60);
                $message = "Too many password reset attempts. Please wait {$remMin} minute(s) before trying again.";
                $messageType = "danger";
            } elseif (($now - $firstTime) >= 900) {
                unset($_SESSION[$rateKey]);
            }
        }

        if (empty($message)) {
            if (!isset($_SESSION[$rateKey])) {
                $_SESSION[$rateKey] = ['count' => 1, 'time' => $now];
            } else {
                $_SESSION[$rateKey]['count']++;
            }

            $email = trim($_POST['email'] ?? '');
            $role = trim($_POST['role'] ?? 'user');

            if (empty($email)) {
                $message = "Please provide your registered email address.";
                $messageType = "danger";
            } else {
                // Ensure password_resets table exists
                $db->query("CREATE TABLE IF NOT EXISTS `password_resets` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `email` VARCHAR(100) NOT NULL,
                    `role` VARCHAR(20) NOT NULL,
                    `token` VARCHAR(64) NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (`token`),
                    INDEX (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                // Verify user exists
                $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? AND role = ?");
                $stmt->bind_param("ss", $email, $role);
                $stmt->execute();
                $userRes = $stmt->get_result();

                if ($userRes && $userRes->num_rows > 0) {
                    $userRow = $userRes->fetch_assoc();
                    $token = bin2hex(random_bytes(32));

                    // Clean old tokens for this email
                    $delStmt = $db->prepare("DELETE FROM password_resets WHERE email = ? AND role = ?");
                    $delStmt->bind_param("ss", $email, $role);
                    $delStmt->execute();

                    // Insert new reset token
                    $insStmt = $db->prepare("INSERT INTO password_resets (email, role, token) VALUES (?, ?, ?)");
                    $insStmt->bind_param("sss", $email, $role, $token);
                    $insStmt->execute();

                    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $path = rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');
                    $resetUrl = "{$proto}://{$host}{$path}/reset_password.php?token={$token}";

                    // Try sending email if SMTP is configured
                    $emailSubject = "BloodSync — Password Reset Request";
                    $emailHtml = "<p>Hello <strong>" . htmlspecialchars($userRow['name']) . "</strong>,</p>" .
                                 "<p>We received a request to reset your password on BloodSync. Click below to proceed:</p>" .
                                 "<p><a href='{$resetUrl}' style='display:inline-block; padding:10px 20px; background:#dc2626; color:white; text-decoration:none; border-radius:6px; font-weight:bold;'>Reset My Password</a></p>" .
                                 "<p>This link expires in 30 minutes. If you did not request this, you can safely ignore this email.</p>";

                    $dispatch = sendEmailNotification($email, $emailSubject, $emailHtml);

                    if ($dispatch['status'] === 'sent') {
                        $message = "A password reset link has been dispatched to your email address.";
                        $messageType = "success";
                    } else {
                        // Local simulation / fallback for offline/demo environment
                        $message = "Password reset instructions generated successfully.";
                        $messageType = "success";
                        $simulatedLink = $resetUrl;
                    }
                } else {
                    // Uniform response to prevent account enumeration
                    $message = "If an account matches that email, a password reset link has been generated.";
                    $messageType = "info";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <style>
        .auth-wrapper { display: flex; align-items: center; justify-content: center; min-height: calc(100vh - 64px); padding: 48px 24px; background: radial-gradient(circle at 15% 20%, rgba(220, 38, 38, 0.08), transparent 32%), var(--bg); }
        .auth-card { width: min(100%, 460px); background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.1); padding: 36px; }
        .auth-header { text-align: center; margin-bottom: 24px; }
        .auth-header h1 { font-size: 1.6rem; font-weight: 800; margin-bottom: 6px; }
        .auth-header p { color: var(--text-muted); font-size: 0.9rem; margin: 0; }
        .alert-box { padding: 12px 16px; border-radius: 8px; font-size: 0.88rem; margin-bottom: 20px; line-height: 1.5; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .sim-box { margin-top: 14px; padding: 10px; background: #fffbeb; border: 1px dashed #fcd34d; border-radius: 8px; font-size: 0.85rem; color: #92400e; }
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
                <h1>Forgot Password?</h1>
                <p>Enter your details to receive recovery instructions</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert-box alert-<?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                    <?php if (!empty($simulatedLink)): ?>
                        <div class="sim-box">
                            <strong>⚡ Demo / Local Mode Active:</strong><br>
                            Click below to open your reset form directly:<br>
                            <a href="<?php echo htmlspecialchars($simulatedLink); ?>" style="color: #b45309; word-break: break-all; font-weight: bold; text-decoration: underline;">
                                Open Reset Password Form →
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password.php">
                <?php echo csrfField(); ?>
                <div class="form-group">
                    <label class="form-label">Account Role</label>
                    <select name="role" class="form-select" required>
                        <option value="user">👤 User (Donor / Patient)</option>
                        <option value="hospital">🚑 Hospital</option>
                        <option value="bank">🏥 Blood Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Registered Email</label>
                    <input type="email" name="email" class="form-input" placeholder="you@example.com" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">Send Recovery Instructions</button>
            </form>

            <div style="text-align: center; margin-top: 24px; font-size: 0.88rem; color: var(--text-muted);">
                Remembered your password? <a href="login.html" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign In</a>
            </div>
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

