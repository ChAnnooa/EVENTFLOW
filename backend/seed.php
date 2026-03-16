<?php
require_once 'config.php';

$conn = get_db_connection();

$users = [
    [
        'name' => 'Admin User',
        'email' => 'admin@eventflow.com',
        'password' => 'admin123',
        'role' => 'admin'
    ],
    [
        'name' => 'Event Organizer',
        'email' => 'organizer@eventflow.com',
        'password' => 'organizer123',
        'role' => 'organizer'
    ],
    [
        'name' => 'Cristian Arbutante',
        'email' => 'joiner@eventflow.com',
        'password' => 'joiner123',
        'role' => 'joiner'
    ]
];

echo "Starting database seeding...\n";

foreach ($users as $u) {
    $name = $conn->real_escape_string($u['name']);
    $email = $conn->real_escape_string($u['email']);
    $role = $conn->real_escape_string($u['role']);
    $password = password_hash($u['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password', '$role') 
            ON DUPLICATE KEY UPDATE name='$name', password='$password', role='$role'";
    
    if ($conn->query($sql)) {
        echo "User created/updated: $email (Password: {$u['password']})\n";
    } else {
        echo "Error creating user $email: " . $conn->error . "\n";
    }
}

$conn->close();
echo "Seeding complete.\n";
?>
