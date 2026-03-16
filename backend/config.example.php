<?php
// backend/config.php
// Copy this file to config.php and fill in your database credentials.

date_default_timezone_set('Asia/Manila'); // Change to your timezone if needed

define('DB_HOST', '127.0.0.1');   // e.g. 127.0.0.1 or localhost
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'eventflow');   // Your database name

session_start();

function get_db_connection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Simple flash message helper
function set_flash_message($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $msg = [
            'message' => $_SESSION['flash_message'],
            'type'    => $_SESSION['flash_type']
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $msg;
    }
    return null;
}

// Async-like processing helper
function dispatch_background_task($action, $data) {
    $log_entry = date('Y-m-d H:i:s') . " - Action: $action - Data: " . json_encode($data) . PHP_EOL;
    file_put_contents(__DIR__ . '/background_tasks.log', $log_entry, FILE_APPEND);
}
?>
