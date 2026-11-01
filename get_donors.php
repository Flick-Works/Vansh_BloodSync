<?php
header('Content-Type: application/json');
require_once 'session_check.php';
requireLogin(['bank']);
$userId = (int)$_SESSION['user_id'];
require_once 'db.php';

$stmt = $db->prepare("SELECT id, name, phone, blood_type, units, status, DATE_FORMAT(created_at, '%b %d %H:%i') as created_at FROM donations WHERE center_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$donors = [];
while ($row = $result->fetch_assoc()) {
    $donors[] = $row;
}
echo json_encode($donors);
?>
