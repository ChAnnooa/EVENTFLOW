<?php
require_once 'config.php';
$conn = get_db_connection();

if ($conn->query("SHOW COLUMNS FROM events LIKE 'price'")->num_rows == 0) {
    if ($conn->query("ALTER TABLE events ADD COLUMN price DECIMAL(10, 2) DEFAULT 0.00 AFTER target_participants")) {
        echo "Price column added successfully.\n";
    } else {
        echo "Error adding price column: " . $conn->error . "\n";
    }
} else {
    echo "Price column already exists.\n";
}

$conn->close();
?>
