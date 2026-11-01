<?php
header('Content-Type: application/json');
require_once 'session_check.php';
requireLogin(['bank']);
$userId = (int)$_SESSION['user_id'];
require_once 'db.php';

$inventory = [
    'O+' => 0, 'A+' => 0, 'B+' => 0, 'AB+' => 0,
    'O-' => 0, 'A-' => 0, 'B-' => 0, 'AB-' => 0
];
$stmt = $db->prepare("SELECT blood_type, units FROM inventory WHERE center_id = ? ORDER BY blood_type ASC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $inventory[$row['blood_type']] = (int)$row['units'];
}
echo json_encode($inventory);
?>
