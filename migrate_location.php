<?php
// Safe, Non-Destructive Database Migration for BloodSync Google Maps Integration

require_once __DIR__ . '/db.php';

echo "<h3>BloodSync Database Migration — Location Fields</h3>\n";

// Check if requests table exists
$checkTable = $db->query("SHOW TABLES LIKE 'requests'");
if ($checkTable->num_rows === 0) {
    echo "<p style='color:orange;'>Table 'requests' not found. Please run init.php first to seed the initial database.</p>\n";
    exit;
}

// Helper to check if column exists
function columnExists($db, $table, $column) {
    $res = $db->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && $res->num_rows > 0;
}

$columnsToAdd = [
    'latitude' => "ALTER TABLE `requests` ADD COLUMN `latitude` DECIMAL(10,8) NULL AFTER `is_urgent`",
    'longitude' => "ALTER TABLE `requests` ADD COLUMN `longitude` DECIMAL(11,8) NULL AFTER `latitude`",
    'location_address' => "ALTER TABLE `requests` ADD COLUMN `location_address` VARCHAR(255) NULL AFTER `longitude`"
];

foreach ($columnsToAdd as $col => $sql) {
    if (!columnExists($db, 'requests', $col)) {
        if ($db->query($sql)) {
            echo "<p style='color:green;'>✅ Added column <code>$col</code> to requests successfully.</p>\n";
        } else {
            echo "<p style='color:red;'>❌ Failed to add column <code>$col</code>: " . $db->error . "</p>\n";
        }
    } else {
        echo "<p style='color:gray;'>ℹ️ Column <code>$col</code> already exists on requests.</p>\n";
    }
}

// Also ensure users table has latitude and longitude for blood banks / hospitals
$userCols = [
    'latitude' => "ALTER TABLE `users` ADD COLUMN `latitude` DECIMAL(10,8) NULL AFTER `address`",
    'longitude' => "ALTER TABLE `users` ADD COLUMN `longitude` DECIMAL(11,8) NULL AFTER `latitude`"
];

foreach ($userCols as $col => $sql) {
    if (!columnExists($db, 'users', $col)) {
        if ($db->query($sql)) {
            echo "<p style='color:green;'>✅ Added column <code>$col</code> to users successfully.</p>\n";
        } else {
            echo "<p style='color:red;'>❌ Failed to add column <code>$col</code> to users: " . $db->error . "</p>\n";
        }
    } else {
        echo "<p style='color:gray;'>ℹ️ Column <code>$col</code> already exists on users.</p>\n";
    }
}

// Helper to check if index exists
function indexExists($db, $table, $indexName) {
    $res = $db->query("SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
    return $res && $res->num_rows > 0;
}

$indexesToAdd = [
    'requests' => [
        'idx_center_urgent_status' => "ALTER TABLE `requests` ADD INDEX `idx_center_urgent_status` (`center_id`, `is_urgent`, `status`, `created_at`)",
        'idx_user_status' => "ALTER TABLE `requests` ADD INDEX `idx_user_status` (`user_id`, `status`)"
    ],
    'donations' => [
        'idx_center_created' => "ALTER TABLE `donations` ADD INDEX `idx_center_created` (`center_id`, `created_at`)",
        'idx_user_status' => "ALTER TABLE `donations` ADD INDEX `idx_user_status` (`user_id`, `status`)"
    ]
];

foreach ($indexesToAdd as $tbl => $indexes) {
    $checkTbl = $db->query("SHOW TABLES LIKE '$tbl'");
    if ($checkTbl && $checkTbl->num_rows > 0) {
        foreach ($indexes as $idxName => $sql) {
            if (!indexExists($db, $tbl, $idxName)) {
                if ($db->query($sql)) {
                    echo "<p style='color:green;'>✅ Added index <code>$idxName</code> to $tbl successfully.</p>\n";
                } else {
                    echo "<p style='color:red;'>❌ Failed to add index <code>$idxName</code>: " . $db->error . "</p>\n";
                }
            } else {
                echo "<p style='color:gray;'>ℹ️ Index <code>$idxName</code> already exists on $tbl.</p>\n";
            }
        }
    }
}

echo "<p style='color:green; font-weight:bold;'>Migration completed successfully!</p>\n";
?>
