<?php
header('Content-Type: application/json');
require_once 'session_check.php';
requireLogin(['bank']);
$userId = (int)$_SESSION['user_id'];
require_once 'db.php';

$stats = ['total_blood' => 0, 'total_requests' => 0, 'total_donations' => 0];

// Total Inventory Units
$stmt1 = $db->prepare("SELECT SUM(units) as total FROM inventory WHERE center_id = ?");
$stmt1->bind_param("i", $userId);
$stmt1->execute();
if ($row = $stmt1->get_result()->fetch_assoc()) {
    $stats['total_blood'] = $row['total'] ? (int)$row['total'] : 0;
}

// Total Requests
$stmt2 = $db->prepare("SELECT COUNT(*) as total FROM requests WHERE center_id = ?");
$stmt2->bind_param("i", $userId);
$stmt2->execute();
if ($row = $stmt2->get_result()->fetch_assoc()) {
    $stats['total_requests'] = (int)$row['total'];
}

// Total Donations
$stmt3 = $db->prepare("SELECT COUNT(*) as total FROM donations WHERE center_id = ?");
$stmt3->bind_param("i", $userId);
$stmt3->execute();
if ($row = $stmt3->get_result()->fetch_assoc()) {
    $stats['total_donations'] = (int)$row['total'];
}

echo json_encode($stats);
?>
