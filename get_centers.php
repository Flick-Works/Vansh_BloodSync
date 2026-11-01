<?php
header('Content-Type: application/json');
require_once 'db.php';

$city = isset($_GET['city']) ? trim($_GET['city']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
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

$whereClauses = ["role IN ('hospital', 'bank')"];
$params = [];
$types = "";

if (!empty($city) && $city !== 'All') {
    $whereClauses[] = "city = ?";
    $params[] = $city;
    $types .= "s";
}
if (!empty($search)) {
    $whereClauses[] = "(name LIKE ? OR address LIKE ?)";
    $searchWild = '%' . $search . '%';
    $params[] = $searchWild;
    $params[] = $searchWild;
    $types .= "ss";
}
if ($requestedBloodType !== '') {
    $whereClauses[] = "EXISTS (SELECT 1 FROM inventory i WHERE i.center_id = u.id AND i.blood_type = ? AND i.units > 0)";
    $params[] = $requestedBloodType;
    $types .= "s";
}

$whereSql = implode(" AND ", $whereClauses);
$query = "SELECT u.id, u.name, u.role, u.city, u.address, u.phone,
                 (SELECT GROUP_CONCAT(blood_type SEPARATOR ', ') FROM inventory WHERE center_id = u.id AND units > 0) as available_groups
          FROM users u WHERE $whereSql ORDER BY u.city ASC, u.name ASC";

$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$centers = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $centers[] = $row;
    }
}
echo json_encode($centers);
exit;
?>
