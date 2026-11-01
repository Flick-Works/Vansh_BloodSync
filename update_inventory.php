<?php
header('Content-Type: application/json');
require_once 'session_check.php';
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'bank') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if ($data && is_array($data)) {
    $stmt = $db->prepare("INSERT INTO inventory (center_id, blood_type, units) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE units = ?");
    foreach ($data as $type => $units) {
        $units = max(0, (int)$units);
        $stmt->bind_param("isii", $userId, $type, $units, $units);
        $stmt->execute();
    }
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
}
?>
