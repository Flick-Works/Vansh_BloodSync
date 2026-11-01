<?php
header('Content-Type: application/json');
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

// Whitelist of valid blood types — reject arbitrary keys from the client
$valid_blood_types = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

if ($data && is_array($data)) {
    $stmt = $db->prepare("INSERT INTO inventory (center_id, blood_type, units) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE units = ?");
    foreach ($data as $type => $units) {
        // Reject any blood type not in the whitelist
        if (!in_array($type, $valid_blood_types, true)) {
            continue;
        }
        $units = max(0, (int)$units);
        $stmt->bind_param("isii", $userId, $type, $units, $units);
        $stmt->execute();
    }
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
}
?>
