<?php
// backend/user_actions.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if the user is authenticated and is an admin
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        set_flash_message("Unauthorized access.", "danger");
        header("Location: ../index.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $conn = get_db_connection();

    if ($action === 'delete_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        
        // Prevent admin from deleting themselves
        if ($userId === $_SESSION['user']['id']) {
            set_flash_message("You cannot delete your own account.", "danger");
            $conn->close();
            header("Location: ../index.php?view=admin_users");
            exit();
        }

        if ($userId > 0) {
            // Optional: You might want to delete associated events/rsvps here or rely on foreign key cascading.
            // Assuming cascading deletes or simple deletion for now.
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            
            if ($stmt->execute()) {
                set_flash_message("User has been successfully deleted.", "success");
            } else {
                set_flash_message("Failed to delete user. Please try again.", "danger");
            }
            $stmt->close();
        } else {
            set_flash_message("Invalid user ID.", "danger");
        }

        $conn->close();
        header("Location: ../index.php?view=admin_users");
        exit();
    } elseif ($action === 'edit_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? 'joiner';

        // Check valid roles
        $validRoles = ['admin', 'organizer', 'joiner'];
        if (!in_array($role, $validRoles)) {
            $role = 'joiner';
        }

        if ($userId > 0 && !empty($name) && !empty($email)) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $role, $userId);
            
            if ($stmt->execute()) {
                set_flash_message("User profile updated successfully.", "success");
                
                // If the admin is editing their own profile, update their session
                if ($userId === $_SESSION['user']['id']) {
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $email;
                    $_SESSION['user']['role'] = $role;
                    if ($role !== 'admin') {
                        set_flash_message("Your role has changed. You've been redirected.", "warning");
                        $conn->close();
                        header("Location: ../index.php");
                        exit();
                    }
                }
            } else {
                set_flash_message("Failed to update user profile.", "danger");
            }
            $stmt->close();
        } else {
            set_flash_message("Invalid user data provided.", "warning");
        }

        $conn->close();
        header("Location: ../index.php?view=admin_users");
        exit();
    }
    
    // Other actions could be handled here
    
    $conn->close();
    header("Location: ../index.php?view=admin_users");
    exit();
} else {
    header("Location: ../index.php");
    exit();
}
?>
