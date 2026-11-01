<?php
session_start();
require_once 'db.php';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dateOfBirth = trim($_POST['date_of_birth'] ?? '');
$password = $_POST['password'] ?? '';
$role = trim($_POST['role'] ?? '');
$city = trim($_POST['city'] ?? '');
$address = trim($_POST['address'] ?? '');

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

// Hash password and insert
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$dbDateOfBirth = !empty($dateOfBirth) ? $dateOfBirth : null;
$insStmt = $db->prepare("INSERT INTO users (name, email, password, phone, date_of_birth, age, role, city, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insStmt->bind_param("sssssisss", $name, $email, $hashedPassword, $phone, $dbDateOfBirth, $age, $role, $city, $address);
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
$_SESSION['user_id'] = $userId;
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
