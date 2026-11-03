<?php
require_once 'session_check.php';
requireLogin(['bank']);
$center_id = (int)$_SESSION['user_id'];
$center_name = preg_replace('/[^a-zA-Z0-9]/', '_', $_SESSION['user_name']);

require_once 'db.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="BloodSync_' . $center_name . '_Report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Sanitize cells that could be interpreted as a spreadsheet formula
$sanitize = function($val) {
    if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@', '|', "\t", "\r"], true)) {
        return "'" . $val;
    }
    return $val;
};

// Write Inventory
fputcsv($output, ['--- BLOOD INVENTORY ---']);
fputcsv($output, ['Blood Type', 'Units Available']);
$stmt = $db->prepare("SELECT blood_type, units FROM inventory WHERE center_id = ?");
$stmt->bind_param("i", $center_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    fputcsv($output, [$row['blood_type'], (int)$row['units']]);
}

fputcsv($output, []);

// Write Donors
fputcsv($output, ['--- DONOR RECORDS ---']);
fputcsv($output, ['Donor Name', 'Phone Number', 'Blood Type', 'Units', 'Status', 'Date']);
$stmt = $db->prepare("SELECT name, phone, blood_type, units, status, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as date FROM donations WHERE center_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $center_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $phone_text = "\t" . $row['phone']; // Tab prefix preserves leading zeros in Excel without formula evaluation
    $date_text  = $row['date'];
    fputcsv($output, [
        $sanitize($row['name']),
        $phone_text,
        $row['blood_type'],
        (int)$row['units'],
        ucfirst($row['status']),
        $date_text
    ]);
}

fclose($output);
exit;
?>
