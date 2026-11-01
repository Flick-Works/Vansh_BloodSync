<?php
header('Content-Type: application/json');
require_once 'session_check.php';
requireLogin(['user', 'hospital', 'bank']);
require_once 'db.php';

$userId = (int)$_SESSION['user_id'];
$scope = isset($_GET['scope']) ? trim($_GET['scope']) : '';
$typeFilter = isset($_GET['type']) ? trim($_GET['type']) : '';

$orderBy = ($scope === 'mine')
    ? "r.created_at DESC"
    : "r.is_urgent DESC, CASE WHEN r.status = 'pending' THEN 1 WHEN r.status = 'completed' THEN 2 ELSE 3 END, r.created_at DESC";

$baseSql = "SELECT r.id, r.user_id, r.center_id, r.requester_name, r.requester_type, r.phone, r.blood_type, r.units, r.status, r.is_urgent, 
                   r.latitude, r.longitude, r.location_address,
                   c.name as center_name, c.phone as center_phone, c.address as center_address, c.city as center_city,
                   DATE_FORMAT(r.created_at, '%b %d %H:%i') as created_at 
            FROM requests r
            LEFT JOIN users c ON r.center_id = c.id
            WHERE ";

if ($scope === 'hospital') {
    if ($typeFilter === 'hospital') {
        $stmt = $db->prepare($baseSql . "(r.user_id = ? OR r.center_id = ?) AND r.requester_type = 'hospital' ORDER BY " . $orderBy);
        $stmt->bind_param("ii", $userId, $userId);
    } else {
        $stmt = $db->prepare($baseSql . "(r.user_id = ? OR r.center_id = ?) ORDER BY " . $orderBy);
        $stmt->bind_param("ii", $userId, $userId);
    }
} elseif ($scope === 'mine') {
    if ($typeFilter === 'hospital') {
        $stmt = $db->prepare($baseSql . "r.user_id = ? AND r.requester_type = 'hospital' ORDER BY " . $orderBy);
        $stmt->bind_param("i", $userId);
    } else {
        $stmt = $db->prepare($baseSql . "r.user_id = ? ORDER BY " . $orderBy);
        $stmt->bind_param("i", $userId);
    }
} else {
    // Show requests destined for this center
    if ($typeFilter === 'hospital') {
        $stmt = $db->prepare($baseSql . "r.center_id = ? AND r.requester_type = 'hospital' ORDER BY " . $orderBy);
        $stmt->bind_param("i", $userId);
    } else {
        $stmt = $db->prepare($baseSql . "r.center_id = ? ORDER BY " . $orderBy);
        $stmt->bind_param("i", $userId);
    }
}

$requests = [];
if ($stmt && $stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
}

echo json_encode($requests);
exit;
?>
