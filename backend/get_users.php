<?php
// backend/get_users.php
require_once 'config.php';

function get_all_users() {
    $conn = get_db_connection();
    
    $users = [];
    // Assuming users table has id, name, email, role, created_at, profile_pic
    // We will select everything safely
    $sql = "SELECT id, name, email, role, created_at, profile_pic FROM users ORDER BY created_at DESC";
    $result = $conn->query($sql);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
    
    $conn->close();
    return $users;
}
?>
