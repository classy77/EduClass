<?php
session_start();
require_once '../config/database.php';
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Sanitize and validate input
$name = trim($_POST['name'] ?? '');
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password_plain = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

// Basic server-side validation
if (!$name || !$email || !$password_plain || !$role) {
    header('Location: ../register.php?error=required');
    exit;
}

// Check if user already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    header('Location: ../register.php?error=exists');
    exit;
}

// Hash the password securely
$password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);

// Insert new user
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
$success = $stmt->execute([$name, $email, $password_hashed, $role]);

if ($success) {
    // Send welcome email with PHPMailer
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.example.com';  // Your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'announcement.educlass@gmail.com';
        $mail->Password   = 'vtwdxqvllmidccvs';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('announcement.educlass@gmail.com', 'EduClass');
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Welcome to EduClass – Your Learning Journey Begins';

$mail->Body = "
    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.5;'>
        <h1 style='color: #2f74ff;'>Welcome, " . htmlspecialchars($name) . "!</h1>
        <p>Thank you for joining <strong>EduClass</strong>, your premier platform for online education and collaboration with expert educators.</p>
        <p>We're excited to have you as part of our learning community. Here are a few things to get you started:</p>
        <ul>
            <li>Browse and enroll in courses tailored to your interests and career goals.</li>
            <li>Access assignments, materials, and announcements in one convenient place.</li>
            <li>Track your progress and get feedback directly from your instructors.</li>
        </ul>
        <p>To log in to your account:<br>
        <strong>URL:</strong> <a href='https://yourdomain.com/login.php'>https://yourdomain.com/login.php</a></p>
        <p>If you have any questions or need assistance, our support team is here to help. Simply reply to this email or visit our <a href='https://yourdomain.com/contact.php'>Contact Us</a> page.</p>
        <p>Happy learning!<br>The EduClass Team</p>
        <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;' />
        <p style='font-size: 12px; color: #888;'>This email was sent to " . htmlspecialchars($email) . ". If you did not register for EduClass, please ignore this message.</p>
    </div>
";

$mail->AltBody = "Welcome, $name!\n\nThank you for joining EduClass, your premier platform for online education and collaboration with expert educators.\n\n"
    . "Get started by browsing courses, accessing assignments, and tracking your progress.\n\n"
    . "Login at: https://yourdomain.com/login.php\n\n"
    . "If you need help, contact support at https://yourdomain.com/contact.php\n\n"
    . "Happy learning!\nEduClass Team\n\n"
    . "If you did not register for EduClass, please ignore this email.";

        $mail->send();
    } catch (Exception $e) {
        error_log("Failed to send welcome email to $email: " . $mail->ErrorInfo);
    }
    header("Location: ../login.php?success=registered");
    exit;
} else {
    header('Location: ../register.php?error=dberror');
    exit;
}
