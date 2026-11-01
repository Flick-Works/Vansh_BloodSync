<?php
// Non-destructive migration for date of birth and age fields.
$db = new mysqli("localhost", "root", "", "blood_bank");
if ($db->connect_error) {
    die("Database connection failed: " . $db->connect_error);
}

$tableCheck = $db->query("SHOW TABLES LIKE 'users'");
if (!$tableCheck || $tableCheck->num_rows === 0) {
    die("The users table was not found. Run init.php first.");
}

function hasColumn($db, $column) {
    $column = $db->real_escape_string($column);
    $result = $db->query("SHOW COLUMNS FROM users LIKE '$column'");
    return $result && $result->num_rows > 0;
}

if (!hasColumn($db, 'date_of_birth')) {
    if (!$db->query("ALTER TABLE users ADD COLUMN date_of_birth DATE NULL AFTER phone")) {
        die("Could not add date_of_birth: " . $db->error);
    }
}

if (!hasColumn($db, 'age')) {
    if (!$db->query("ALTER TABLE users ADD COLUMN age TINYINT UNSIGNED NULL AFTER date_of_birth")) {
        die("Could not add age: " . $db->error);
    }
}

$donationTable = $db->query("SHOW TABLES LIKE 'donations'");
if ($donationTable && $donationTable->num_rows > 0) {
    $donationAge = $db->query("SHOW COLUMNS FROM donations LIKE 'age'");
    if (!$donationAge || $donationAge->num_rows === 0) {
        if (!$db->query("ALTER TABLE donations ADD COLUMN age TINYINT UNSIGNED NULL AFTER phone")) {
            die("Could not add donation age: " . $db->error);
        }
    }
}

echo "Date of birth and age fields are ready.";
?>
