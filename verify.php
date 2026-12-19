<?php
require_once 'db.php';
require_once 'config.php';

$certInput = isset($_GET['cert']) ? trim($_GET['cert']) : (isset($_GET['id']) ? trim($_GET['id']) : '');
$donation = null;
$searched = false;
$error = '';

if (!empty($certInput)) {
    $searched = true;
    // Extract numeric ID if formatted as BS-2026-DON-000123
    $donationId = 0;
    if (preg_match('/^(?:BS-(?:\d{4}-)?DON-)?(\d+)$/i', $certInput, $matches)) {
        $donationId = (int)$matches[1];
    }

    if ($donationId > 0) {
        $stmt = $db->prepare("
            SELECT d.id, d.name, d.blood_type, d.units, d.status, d.created_at,
                   u.name as center_name, u.city as center_city, u.address as center_address
            FROM donations d
            JOIN users u ON d.center_id = u.id
            WHERE d.id = ? AND d.status = 'completed'
        ");
        if ($stmt) {
            $stmt->bind_param("i", $donationId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                $donation = $res->fetch_assoc();
            } else {
                $error = "No completed donation record found matching Certificate ID #{$certInput}.";
            }
        }
    } else {
        $error = "Invalid Certificate ID format.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Blood Donation Certificate — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <style>
        .verify-wrapper {
            min-height: calc(100vh - 70px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: radial-gradient(circle at 10% 20%, rgba(220, 38, 38, 0.08), transparent 35%), var(--bg);
        }
        .verify-card {
            width: min(100%, 680px);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.09);
            padding: 36px;
            text-align: center;
        }
        .verify-badge-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 16px;
        }
        .badge-success-glow {
            background: rgba(16, 185, 129, 0.15);
            border: 2px solid #10b981;
            color: #10b981;
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.25);
        }
        .badge-danger-glow {
            background: rgba(239, 68, 68, 0.15);
            border: 2px solid #ef4444;
            color: #ef4444;
        }
        .cert-table {
            width: 100%;
            margin: 24px 0;
            border-collapse: collapse;
            text-align: left;
        }
        .cert-table tr {
            border-bottom: 1px solid var(--border);
        }
        .cert-table td {
            padding: 12px 14px;
            font-size: 0.95rem;
        }
        .cert-table td:first-child {
            color: var(--text-muted);
            font-weight: 600;
            width: 40%;
        }
        .cert-table td:last-child {
            color: var(--text);
            font-weight: 700;
        }
        .blood-pill {
            display: inline-block;
            background: #dc2626;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.html" class="navbar-brand">
            <div class="logo">🩸</div>
            BloodSync
        </a>
        <div class="navbar-actions">
            <a href="index.html" class="nav-btn nav-btn-ghost">Home</a>
            <a href="centers.php" class="nav-btn nav-btn-ghost">Directory</a>
            <a href="login.html" class="nav-btn nav-btn-highlight">Sign In</a>
        </div>
    </nav>

    <div class="verify-wrapper">
        <div class="verify-card animate-in">
            <?php if ($donation): ?>
                <div class="verify-badge-icon badge-success-glow">✓</div>
                <h1 style="font-size: 1.8rem; margin: 0 0 8px; color: #10b981;">Authentic Certificate Verified</h1>
                <p style="color: var(--text-muted); margin: 0 0 20px;">This certificate is authenticated and recorded on the BloodSync Central Registry.</p>

                <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: 12px; padding: 12px; margin-bottom: 20px;">
                    <span style="font-size: 0.85rem; font-family: monospace; font-weight: 700; color: #047857;">
                        CERTIFICATE ID: BS-2026-DON-<?php echo str_pad($donation['id'], 6, '0', STR_PAD_LEFT); ?>
                    </span>
                </div>

                <table class="cert-table">
                    <tr>
                        <td>Donor Name</td>
                        <td><?php echo htmlspecialchars($donation['name']); ?></td>
                    </tr>
                    <tr>
                        <td>Blood Group &amp; Units</td>
                        <td>
                            <span class="blood-pill"><?php echo htmlspecialchars($donation['blood_type']); ?></span>
                            &nbsp; (<?php echo (int)$donation['units']; ?> Unit<?php echo $donation['units'] > 1 ? 's' : ''; ?>)
                        </td>
                    </tr>
                    <tr>
                        <td>Receiving Blood Center</td>
                        <td><?php echo htmlspecialchars($donation['center_name']); ?></td>
                    </tr>
                    <tr>
                        <td>Center Location</td>
                        <td><?php echo htmlspecialchars($donation['center_address'] . ', ' . $donation['center_city']); ?></td>
                    </tr>
                    <tr>
                        <td>Date of Donation</td>
                        <td><?php echo date('F d, Y - h:i A', strtotime($donation['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <td>Verification Status</td>
                        <td><span style="color: #10b981;">● Officially Confirmed &amp; Stocked</span></td>
                    </tr>
                </table>

                <div style="display: flex; gap: 12px; justify-content: center; margin-top: 24px;">
                    <a href="index.html" class="btn btn-outline" style="width: auto; padding: 10px 24px;">← BloodSync Home</a>
                    <a href="verify.php" class="btn btn-primary" style="width: auto; padding: 10px 24px;">🔍 Check Another</a>
                </div>

            <?php else: ?>
                <div class="verify-badge-icon badge-danger-glow" style="margin-bottom: 12px;">🛡️</div>
                <h1 style="font-size: 1.8rem; margin: 0 0 8px;">Certificate Authenticator</h1>
                <p style="color: var(--text-muted); margin: 0 0 24px;">Enter the Certificate ID found on the donation certificate to verify its validity.</p>

                <?php if ($searched && !empty($error)): ?>
                    <div style="background: var(--danger-bg); color: var(--danger); border: 1px solid var(--danger-border); padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem;">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="GET" action="verify.php">
                    <div class="form-group" style="text-align: left;">
                        <label class="form-label">Certificate ID</label>
                        <input type="text" name="cert" class="form-input" placeholder="e.g. BS-2026-DON-000001 or 1" value="<?php echo htmlspecialchars($certInput); ?>" required style="font-size: 1.05rem; padding: 12px;">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem;">Verify Certificate Authenticity</button>
                </form>

                <div style="margin-top: 28px; font-size: 0.85rem; color: var(--text-muted);">
                    All certificates issued by BloodSync partner blood centers are signed and verifiable online 24/7.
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

