<?php
// backend/auth.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = get_db_connection();

    if ($action === 'register') {
        $name = $_POST['fullName'] ?? '';
        $role = $conn->real_escape_string($_POST['role'] ?? 'joiner');
        
        if (empty($name) && $role === 'admin') {
            $name = 'Admin/Organizer';
        }
        
        $name = $conn->real_escape_string($name);
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirmPassword'];

        if ($password !== $confirmPassword) {
            set_flash_message("Passwords do not match.", "danger");
            header("Location: ../index.php?modal=register");
            exit();
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hashedPassword', '$role')";
        
        if ($conn->query($sql)) {
            set_flash_message("Registration successful! Please login.", "success");
            dispatch_background_task('user_registered', ['email' => $email]);
            header("Location: ../index.php?modal=login");
            exit();
        } else {
            set_flash_message("Error: " . $conn->error, "danger");
            header("Location: ../index.php?modal=register");
            exit();
        }
    } 
    elseif ($action === 'login') {
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];

        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                
                $target = ($user['role'] === 'admin') ? 'dashboard_admin' : (($user['role'] === 'organizer') ? 'events' : 'dashboard_joiner');
                
                header("Location: ../index.php?view=$target");
                exit();
            }
        }
        set_flash_message("Invalid email or password.", "danger");
        header("Location: ../index.php?modal=login");
        exit();
    } elseif ($action === 'update_profile') {
        if (!isset($_SESSION['user'])) {
            header("Location: ../index.php");
            exit();
        }

        $userId = $_SESSION['user']['id'];
        $name = $conn->real_escape_string($_POST['fullName']);
        $email = $conn->real_escape_string($_POST['email']);
        
        $sql = "UPDATE users SET name = '$name', email = '$email' WHERE id = $userId";
        
        if ($conn->query($sql)) {
            $_SESSION['user']['name'] = $name; 
            $_SESSION['user']['email'] = $email;
            
            // Handle profile picture upload
            if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === 0) {
                $uploadDir = '../uploads/profiles/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileExt = strtolower(pathinfo($_FILES['profilePic']['name'], PATHINFO_EXTENSION));
                $newFileName = 'profile_' . $userId . '_' . time() . '.' . $fileExt;
                $targetFile = $uploadDir . $newFileName;
                
                if (move_uploaded_file($_FILES['profilePic']['tmp_name'], $targetFile)) {
                    $profilePicUrl = 'uploads/profiles/' . $newFileName;
                    $conn->query("UPDATE users SET profile_pic = '$profilePicUrl' WHERE id = $userId");
                    $_SESSION['user']['profile_pic'] = $profilePicUrl;
                    set_flash_message("Profile and picture updated successfully!", "success");
                } else {
                    set_flash_message("Profile updated, but picture upload failed.", "warning");
                }
            } else {
                set_flash_message("Profile updated successfully!", "success");
            }
        } else {
            set_flash_message("Error updating profile: " . $conn->error, "danger");
        }
        
        $currentView = $_POST['currentView'] ?? 'dashboard';
        header("Location: ../index.php?view=$currentView");
        exit();
    }

    $conn->close();
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: ../index.php");
    exit();
}
?>
