<?php
require_once 'session_check.php'; // Applies secure cookie params before session_start
require_once 'db.php';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dateOfBirth = trim($_POST['date_of_birth'] ?? '');
$password = $_POST['password'] ?? '';
$role = trim($_POST['role'] ?? '');
$city = trim($_POST['city'] ?? '');
$address = trim($_POST['address'] ?? '');

// Rate limiting: max 4 registrations per 10 minutes per IP/session to prevent bot spam
$now = time();
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$regKey = 'reg_throttle_' . md5($clientIp);
if (!isset($_SESSION[$regKey])) {
    $_SESSION[$regKey] = ['count' => 1, 'time' => $now];
} else {
    if ($_SESSION[$regKey]['count'] >= 4 && ($now - $_SESSION[$regKey]['time']) < 600) {
        $remainingMin = ceil((600 - ($now - $_SESSION[$regKey]['time'])) / 60);
        header("Location: register.html?role=$role&error=" . urlencode("Too many registrations. Please wait $remainingMin minute(s) before creating another account."));
        exit;
    } elseif (($now - $_SESSION[$regKey]['time']) >= 600) {
        $_SESSION[$regKey] = ['count' => 1, 'time' => $now];
    } else {
        $_SESSION[$regKey]['count']++;
    }
}

// Validate
if (strlen($password) < 6) {
    header("Location: register.html?role=$role&error=" . urlencode("Password must be at least 6 characters."));
    exit;
}

$age = null;
if ($role === 'user') {
    $birthDate = DateTime::createFromFormat('!Y-m-d', $dateOfBirth);
    $today = new DateTime('today');
    if (!$birthDate || $birthDate->format('Y-m-d') !== $dateOfBirth || $birthDate > $today) {
        header("Location: register.html?role=$role&error=" . urlencode("Please enter a valid date of birth."));
        exit;
    }
    $age = $birthDate->diff($today)->y;
}

// Check if email already exists
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$check = $stmt->get_result();
if ($check->num_rows > 0) {
    header("Location: register.html?role=$role&error=" . urlencode("An account with this email already exists."));
    exit;
}

// Geocoding and coordinates handling for new blood banks and hospitals
$latitude = (isset($_POST['latitude']) && $_POST['latitude'] !== '' && is_numeric($_POST['latitude']))
    ? (float)$_POST['latitude']
    : null;
$longitude = (isset($_POST['longitude']) && $_POST['longitude'] !== '' && is_numeric($_POST['longitude']))
    ? (float)$_POST['longitude']
    : null;

// If coordinates not supplied via browser GPS, fallback to regional city centroid mapping
if (($latitude === null || $longitude === null) && in_array($role, ['bank', 'hospital'], true) && !empty($city)) {
    $cityCoords = [
        'ahmedabad'    => [23.0225, 72.5714],
        'surat'        => [21.1702, 72.8311],
        'vadodara'     => [22.3072, 73.1812],
        'rajkot'       => [22.3039, 70.8022],
        'mumbai'       => [19.0760, 72.8777],
        'gandhinagar'  => [23.2156, 72.6369],
        'bhavnagar'    => [21.7645, 72.1519],
        'jamnagar'     => [22.4707, 70.0577],
        'junagadh'     => [21.5222, 70.4579],
        'anand'        => [22.5458, 72.8989],
        'nadiad'       => [22.6916, 72.8634],
        'bharuch'      => [21.7051, 72.9959],
        'ankleshwar'   => [21.6264, 73.0028],
        'navsari'      => [20.9467, 72.9520],
        'valsad'       => [20.6100, 72.9250],
        'vapi'         => [20.3718, 72.9043],
        'bhuj'         => [23.2420, 69.6669],
        'gandhidham'   => [23.0753, 70.1337],
        'mehsana'      => [23.5880, 72.3693],
        'patan'        => [23.8340, 72.1280],
        'palanpur'     => [24.1724, 72.4346],
        'himatnagar'   => [23.5977, 72.9698],
        'morbi'        => [22.8120, 70.8380],
        'porbandar'    => [21.6417, 69.6293],
        'surendranagar' => [22.7275, 71.6370],
        'amreli'       => [21.6032, 71.2223],
        'veraval'      => [20.9077, 70.3679],
        'godhra'       => [22.7766, 73.6149],
        'dahod'        => [22.8345, 74.2546],
        'botad'        => [22.1706, 71.6665],
        'delhi'        => [28.6139, 77.2090],
        'bangalore'    => [12.9716, 77.5946],
        'hyderabad'    => [17.3850, 78.4867],
        'chennai'      => [13.0827, 80.2707],
        'kolkata'      => [22.5726, 88.3639],
        'pune'         => [18.5204, 73.8567],
        'jaipur'       => [26.9124, 75.7873]
    ];
    $cleanCity = strtolower(trim($city));
    if (isset($cityCoords[$cleanCity])) {
        $latitude = $cityCoords[$cleanCity][0];
        $longitude = $cityCoords[$cleanCity][1];
    }
}

// Hash password and insert
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$dbDateOfBirth = !empty($dateOfBirth) ? $dateOfBirth : null;
$insStmt = $db->prepare("INSERT INTO users (name, email, password, phone, date_of_birth, age, role, city, address, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insStmt->bind_param("sssssisssdd", $name, $email, $hashedPassword, $phone, $dbDateOfBirth, $age, $role, $city, $address, $latitude, $longitude);
$insStmt->execute();

$userId = $db->insert_id;

// Initialize inventory with 0 units for all blood groups if newly registered role is a blood bank
if ($role === 'bank' && $userId > 0) {
    $bloodGroups = ['O+', 'A+', 'B+', 'AB+', 'O-', 'A-', 'B-', 'AB-'];
    $invInitStmt = $db->prepare("INSERT IGNORE INTO inventory (center_id, blood_type, units) VALUES (?, ?, 0)");
    foreach ($bloodGroups as $bg) {
        $invInitStmt->bind_param("is", $userId, $bg);
        $invInitStmt->execute();
    }
}

// Auto-login after registration
// Regenerate session ID to prevent session fixation after privilege change
session_regenerate_id(true);

$_SESSION['user_id']    = $userId;
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;
$_SESSION['user_phone'] = $phone;
$_SESSION['user_age'] = $age;
$_SESSION['role'] = $role;

// Redirect based on role
switch ($role) {
    case 'user': header('Location: user.php'); break;
    case 'hospital': header('Location: hospital.php'); break;
    case 'bank': header('Location: bank.php'); break;
    default: header('Location: index.html');
}
exit;
?>
