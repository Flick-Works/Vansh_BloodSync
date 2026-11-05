<?php
// ============================================================
// BloodSync — Donation Pledge Handler
// ============================================================
require_once 'session_check.php';
requireLogin(['user']);
require_once 'db.php';
require_once 'error_page.php';

// CSRF protection
$csrf_token = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($csrf_token)) {
    showBloodSyncError("Invalid or expired request token. Please go back and try again.", 'user.php');
}

$user_id    = (int)$_SESSION['user_id'];
$name       = trim($_POST['name'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$age        = 0;
$blood_type = trim($_POST['blood_type'] ?? '');
$units      = (int)($_POST['units'] ?? 0);
$center_id  = (int)($_POST['center_id'] ?? 0);

// Whitelist redirect to prevent open-redirect and javascript: URI injection
$allowed_redirects = ['user.php', 'hospital.php', 'bank.php'];
$redirect_raw      = trim($_POST['redirect'] ?? '');
$redirect          = in_array($redirect_raw, $allowed_redirects, true) ? $redirect_raw : 'user.php';

$ageStmt = $db->prepare("SELECT age FROM users WHERE id = ?");
$ageStmt->bind_param("i", $user_id);
$ageStmt->execute();
$ageResult = $ageStmt->get_result();
if ($ageRow = $ageResult->fetch_assoc()) {
    $age = (int)($ageRow['age'] ?? 0);
}

if ($user_id <= 0 || $center_id <= 0 || $units <= 0 || empty($name) || empty($blood_type)) {
    showBloodSyncError("Please complete the donation form before submitting.", 'user.php');
}

// Donor age safety verification (Must be 18 to 65 years old)
if ($age > 0 && ($age < 18 || $age > 65)) {
    showBloodSyncError("According to national blood safety guidelines, donors must be between 18 and 65 years of age.", 'user.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Pledge Successful — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=14">
</head>
<body>
<?php
// Insert donation AFTER headers are sent (no output buffering issues)
$stmt = $db->prepare("INSERT INTO donations (user_id, center_id, name, phone, age, blood_type, units) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iissisi", $user_id, $center_id, $name, $phone, $age, $blood_type, $units);
$stmt->execute();
?>
    <div class="success-page">
        <div class="success-box animate-in">
            <div class="success-icon" style="background: var(--warning-bg); color: var(--warning);">⏳</div>
            <h2>Thank You, <?php echo htmlspecialchars($name); ?>!</h2>
            <p>Your donation pledge of <strong><?php echo $units; ?> units</strong> of <strong><?php echo htmlspecialchars($blood_type); ?></strong> blood has been sent to the center.</p>
            <p style="margin-top: 10px; font-weight: 600; color: var(--warning);">Status: Pending Confirmation</p>
            <a href="<?php echo htmlspecialchars($redirect); ?>" class="btn btn-primary">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
