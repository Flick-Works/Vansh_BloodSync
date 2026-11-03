<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'session_check.php';
requireLogin(['bank']);

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

// CSRF protection - support JSON body, $_POST, and X-CSRF-Token header
$csrf_token = ($data['csrf_token'] ?? '') ?: ($_POST['csrf_token'] ?? '') ?: ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!validateCsrfToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired security token.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
require_once 'db.php';

// Ensure inventory_logs audit table exists
$db->query("CREATE TABLE IF NOT EXISTS `inventory_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `center_id` INT NOT NULL,
    `blood_type` VARCHAR(10) NOT NULL,
    `old_units` INT NOT NULL,
    `new_units` INT NOT NULL,
    `action` VARCHAR(50) DEFAULT 'manual_update',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`center_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Whitelist of valid blood types — reject arbitrary keys from the client
$valid_blood_types = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

if ($data && is_array($data)) {
    $stmt = $db->prepare("INSERT INTO inventory (center_id, blood_type, units) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE units = ?");
    $logStmt = $db->prepare("INSERT INTO inventory_logs (center_id, blood_type, old_units, new_units, action) VALUES (?, ?, ?, ?, 'manual_adjustment')");
    $oldStmt = $db->prepare("SELECT units FROM inventory WHERE center_id = ? AND blood_type = ?");

    foreach ($data as $type => $units) {
        // Reject any blood type not in the whitelist
        if (!in_array($type, $valid_blood_types, true)) {
            continue;
        }
        $units = max(0, (int)$units);

        // Fetch previous units for audit logging
        $oldUnits = 0;
        if ($oldStmt) {
            $oldStmt->bind_param("is", $userId, $type);
            $oldStmt->execute();
            $oldRes = $oldStmt->get_result();
            if ($oldRow = $oldRes->fetch_assoc()) {
                $oldUnits = (int)$oldRow['units'];
            }
        }

        // Perform inventory update
        $stmt->bind_param("isii", $userId, $type, $units, $units);
        $stmt->execute();

        // Audit log only if value actually changed
        if ($oldUnits !== $units && $logStmt) {
            $logStmt->bind_param("isii", $userId, $type, $oldUnits, $units);
            $logStmt->execute();
        }
    }
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
}
?>
