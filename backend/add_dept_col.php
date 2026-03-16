<?php
require_once 'config.php';
$conn = get_db_connection();

if ($conn->query("SHOW COLUMNS FROM users LIKE 'department'")->num_rows == 0) {
    if ($conn->query("ALTER TABLE users ADD COLUMN department VARCHAR(100) DEFAULT 'General' AFTER profile_pic")) {
        echo "Department column added successfully.\n";
    } else {
        echo "Error adding department column: " . $conn->error . "\n";
    }
} else {
    echo "Department column already exists.\n";
}

$conn->close();
?>
