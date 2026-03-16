<?php
// backend/contact.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = get_db_connection();
    
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $message = $conn->real_escape_string($_POST['message']);
    
    if (empty($name) || empty($email) || empty($message)) {
        set_flash_message("Please fill in all fields.", "danger");
        header("Location: ../index.php?view=home#contact");
        exit();
    }

    // 1. Save to Database
    $sql = "INSERT INTO contact_messages (name, email, message) VALUES ('$name', '$email', '$message')";
    
    if ($conn->query($sql)) {
        // 2. Send Email via SMTP
        require_once 'mailer.php';
        $mailer = new Mailer();
        
        $to = "arbutantecristian6@gmail.com";
        $subject = "EventFlow - Message from " . $name;
        $body = "You have received a new message from your website contact form.\n\n".
                "Name: $name\n".
                "Email: $email\n\n".
                "Message:\n$message";

        if ($mailer->send($to, $subject, $body, $email, $name)) {
            set_flash_message("Thank you! Your message has been sent successfully.", "success");
        } else {
            set_flash_message("Message saved, but we couldn't send the email notification. We'll check it soon!", "warning");
        }
    } else {
        set_flash_message("Error: " . $conn->error, "danger");
    }

    $conn->close();
    header("Location: ../index.php?view=home#contact");
    exit();
}

header("Location: ../index.php");
exit();
?>
