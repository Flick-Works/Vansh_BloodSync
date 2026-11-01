<?php
header('Content-Type: application/json');
require_once 'db.php';

$city = isset($_GET['city']) ? $db->real_escape_string($_GET['city']) : '';
$search = isset($_GET['search']) ? $db->real_escape_string($_GET['search']) : '';
if (isset($_GET['blood_type']) && !is_string($_GET['blood_type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid blood type filter']);
    exit;
}
$requestedBloodType = isset($_GET['blood_type']) && is_string($_GET['blood_type'])
    ? strtoupper(trim($_GET['blood_type']))
    : '';
$validBloodTypes = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
if ($requestedBloodType !== '' && !in_array($requestedBloodType, $validBloodTypes, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid blood type filter']);
    exit;
}
$bloodType = $requestedBloodType === '' ? '' : $db->real_escape_string($requestedBloodType);

$where = "role IN ('hospital', 'bank')";
if (!empty($city) && $city !== 'All') {
    $where .= " AND city = '$city'";
}
if (!empty($search)) {
    $where .= " AND (name LIKE '%$search%' OR address LIKE '%$search%')";
}
if ($bloodType !== '') {
    $where .= " AND EXISTS (SELECT 1 FROM inventory i WHERE i.center_id = u.id AND i.blood_type = '$bloodType' AND i.units > 0)";
}

$query = "SELECT u.id, u.name, u.role, u.city, u.address, u.phone,
                 (SELECT GROUP_CONCAT(blood_type SEPARATOR ', ') FROM inventory WHERE center_id = u.id AND units > 0) as available_groups
          FROM users u WHERE $where ORDER BY u.city ASC, u.name ASC";
$result = $db->query($query);
$centers = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $centers[] = $row;
    }
}
echo json_encode($centers);
?>
