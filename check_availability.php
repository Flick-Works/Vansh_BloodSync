<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'session_check.php';
require_once 'db.php';

$city = isset($_GET['city']) ? trim($_GET['city']) : '';
$bloodType = isset($_GET['blood_type']) ? trim($_GET['blood_type']) : '';
$units = isset($_GET['units']) ? (int)$_GET['units'] : 0;

$hasCoords = (isset($_GET['lat']) && $_GET['lat'] !== '' && is_numeric($_GET['lat']) && 
              isset($_GET['lng']) && $_GET['lng'] !== '' && is_numeric($_GET['lng']));
$lat = $hasCoords ? (float)$_GET['lat'] : null;
$lng = $hasCoords ? (float)$_GET['lng'] : null;

// Whitelist valid blood types
$validBloodTypes = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

// Require valid blood type and units, and at least city OR coordinates
if (!$bloodType || !in_array($bloodType, $validBloodTypes, true) || $units <= 0 || (!$city && !$hasCoords)) {
    echo json_encode([]);
    exit;
}

// Medical ABO & Rh Blood Compatibility Mapping
$compatibility = [
    'O-'  => ['O-'],
    'O+'  => ['O+', 'O-'],
    'A-'  => ['A-', 'O-'],
    'A+'  => ['A+', 'A-', 'O+', 'O-'],
    'B-'  => ['B-', 'O-'],
    'B+'  => ['B+', 'B-', 'O+', 'O-'],
    'AB-' => ['AB-', 'A-', 'B-', 'O-'],
    'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-']
];

$compatibleTypes = isset($compatibility[$bloodType]) ? $compatibility[$bloodType] : [$bloodType];
$typePlaceholders = implode(',', array_fill(0, count($compatibleTypes), '?'));

$params = [];
$types = '';

if ($hasCoords) {
    // Parameterized Haversine formula
    $distFormula = "(CASE WHEN u.latitude IS NOT NULL AND u.longitude IS NOT NULL THEN ROUND((6371 * acos(least(1.0, cos(radians(?)) * cos(radians(u.latitude)) * cos(radians(u.longitude) - radians(?)) + sin(radians(?)) * sin(radians(u.latitude))))), 1) ELSE NULL END)";
    
    // We need $lat, $lng, $lat for the select distance formula
    $params[] = $lat;
    $params[] = $lng;
    $params[] = $lat;
    $types .= "ddd";

    $whereLocation = "1=1";
    if (!empty($city)) {
        // If city is also provided, search within city or within 60 km
        $whereLocation = "(u.city = ? OR ($distFormula IS NOT NULL AND $distFormula <= 60.0))";
        $params[] = $city;
        $params[] = $lat;
        $params[] = $lng;
        $params[] = $lat;
        $types .= "sddd";
    } else {
        // Search strictly around pinned GPS coordinates within 100 km
        $whereLocation = "($distFormula IS NOT NULL AND $distFormula <= 100.0)";
        $params[] = $lat;
        $params[] = $lng;
        $params[] = $lat;
        $types .= "ddd";
    }

    $query = "SELECT u.id, u.name, u.city, u.address, u.phone, 
                     i.blood_type as available_blood_type, i.units,
                     $distFormula as distance_km
              FROM users u 
              JOIN inventory i ON u.id = i.center_id 
              WHERE $whereLocation
                AND i.blood_type IN ($typePlaceholders) 
                AND i.units >= ? 
                AND u.role = 'bank'
              ORDER BY (CASE WHEN i.blood_type = ? THEN 1 ELSE 2 END), 
                       (CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END),
                       distance_km ASC, 
                       i.units DESC";

    foreach ($compatibleTypes as $cType) {
        $params[] = $cType;
        $types .= "s";
    }
    $params[] = $units;
    $types .= "i";
    $params[] = $bloodType;
    $types .= "s";

} else {
    $query = "SELECT u.id, u.name, u.city, u.address, u.phone,
                     i.blood_type as available_blood_type, i.units,
                     NULL as distance_km
              FROM users u 
              JOIN inventory i ON u.id = i.center_id 
              WHERE u.city = ? 
                AND i.blood_type IN ($typePlaceholders) 
                AND i.units >= ? 
                AND u.role = 'bank'
              ORDER BY (CASE WHEN i.blood_type = ? THEN 1 ELSE 2 END), 
                       i.units DESC";

    $params[] = $city;
    $types .= "s";
    foreach ($compatibleTypes as $cType) {
        $params[] = $cType;
        $types .= "s";
    }
    $params[] = $units;
    $types .= "i";
    $params[] = $bloodType;
    $types .= "s";
}

$stmt = $db->prepare($query);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $centers = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['is_exact_match'] = ($row['available_blood_type'] === $bloodType);
            $row['requested_blood_type'] = $bloodType;
            $row['distance_km'] = $row['distance_km'] !== null ? (float)$row['distance_km'] : null;
            $centers[] = $row;
        }
    }
    echo json_encode($centers);
} else {
    echo json_encode([]);
}
exit;
?>
