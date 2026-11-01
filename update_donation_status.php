<?php
require_once 'session_check.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'bank') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// CSRF protection
$csrf_token = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired security token.']);
    exit;
}

require_once 'db.php';

$donation_id = isset($_POST['donation_id']) ? (int)$_POST['donation_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($donation_id === 0 || $action !== 'confirm') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

// Ensure the donation belongs to this bank and is pending
$center_id = (int)$_SESSION['user_id'];
$chkStmt = $db->prepare("SELECT id, units, blood_type FROM donations WHERE id = ? AND center_id = ? AND status = 'pending'");
$chkStmt->bind_param("ii", $donation_id, $center_id);
$chkStmt->execute();
$res = $chkStmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Donation not found or already processed']);
    exit;
}

$donation = $res->fetch_assoc();
$units = (int)$donation['units'];
$blood_type = $donation['blood_type'];

$db->begin_transaction();
try {
    $updDonation = $db->prepare("UPDATE donations SET status = 'completed' WHERE id = ?");
    $updDonation->bind_param("i", $donation_id);
    $updDonation->execute();

    // Use ON DUPLICATE KEY UPDATE to handle both cases: existing row or newly initialized row
    $updInventory = $db->prepare("INSERT INTO inventory (center_id, blood_type, units) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE units = units + ?");
    $updInventory->bind_param("isii", $center_id, $blood_type, $units, $units);
    $updInventory->execute();

    $db->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $db->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
