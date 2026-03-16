<?php
require_once 'config.php';
$conn = get_db_connection();

$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "Tables in database:\n";
    while ($row = $result->fetch_array()) {
        echo "- " . $row[0] . "\n";
    }
} else {
    echo "Error listing tables: " . $conn->error . "\n";
}

$conn->close();
?>
