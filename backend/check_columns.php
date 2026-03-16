<?php
require_once 'config.php';
$conn = get_db_connection();

function check_columns($conn, $table) {
    echo "\nColumns in $table:\n";
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "Error: Table $table not found.\n";
    }
}

check_columns($conn, 'users');
check_columns($conn, 'events');
check_columns($conn, 'notifications');
check_columns($conn, 'event_images');

$conn->close();
?>
