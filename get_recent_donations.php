<?php
header('Content-Type: application/json');
require_once 'session_check.php';

// Require authentication — donor PII (names + blood types) must not be publicly accessible
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

require_once 'db.php';

$result = $db->prepare("SELECT name, blood_type, units, DATE_FORMAT(created_at, '%b %d %H:%i') as created_at FROM donations ORDER BY created_at DESC LIMIT 5");
$result->execute();
$res = $result->get_result();
$donations = [];
while ($row = $res->fetch_assoc()) {
    $donations[] = $row;
}
echo json_encode($donations);
?>
