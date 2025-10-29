<?php
session_start();
require_once '../config/database.php';
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Teacher authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

// Collect and validate input
$class_id = $_POST['class_id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$deadline = $_POST['deadline'] ?? '';
$max_points = $_POST['max_points'] ?? 100;

if (empty($class_id) || empty($title) || empty($description) || empty($deadline)) {
    header('Location: create.php?error=missing');
    exit;
}

// Verify teacher owns the class
$stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    header('Location: create.php?error=unauthorized');
    exit;
}

try {
    // Insert assignment
    $stmt = $pdo->prepare("INSERT INTO assignments (class_id, title, description, deadline, max_points) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$class_id, $title, $description, $deadline, $max_points]);
    $assignment_id = $pdo->lastInsertId();

    // Fetch students in the class to notify
    $stmt = $pdo->prepare("
        SELECT u.email, u.name
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        WHERE e.class_id = ?
    ");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();

    // Prepare PHPMailer
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.example.com';  
    $mail->SMTPAuth = true;
    $mail->Username = 'announcement.educlass@gmail.com';  
    $mail->Password = 'vtwdxqvllmidccvs';      
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->setFrom('announcement.educlass@gmail.com', 'EduClass');
    $mail->Subject = "New Assignment Posted: $title";
    $mail->isHTML(true);

    // Email body template
    $body_template = "
        <h1>New Assignment Posted</h1>
        <p>Dear %s,</p>
        <p>A new assignment titled <strong>%s</strong> has been posted for your class.</p>
        <p>Description: %s</p>
        <p>Deadline: %s</p>
        <p>Maximum Points: %s</p>
        <p>Please check your EduClass portal for more details and submit before the deadline.</p>
        <p>Best regards,<br>EduClass Team</p>
    ";

    // Send emails to each student
    foreach ($students as $student) {
        try {
            $mail->clearAddresses();
            $mail->addAddress($student['email'], $student['name']);
            $mail->Body = sprintf(
                $body_template,
                htmlspecialchars($student['name']),
                htmlspecialchars($title),
                nl2br(htmlspecialchars($description)),
                date('M j, Y g:i A', strtotime($deadline)),
                htmlspecialchars($max_points)
            );
            $mail->AltBody = "Dear {$student['name']},\n\nA new assignment '{$title}' has been posted for your class.\nDescription: {$description}\nDeadline: {$deadline}\nMax Points: {$max_points}\n\nPlease check your EduClass portal.\n\nBest regards,\nEduClass Team";

            $mail->send();
        } catch (Exception $e) {
            error_log("Failed to send assignment notification to {$student['email']}: " . $mail->ErrorInfo);
            // Continue sending to other students despite error
        }
    }

    header('Location: list.php?class_id=' . $class_id . '&created=1');
    exit;

} catch (PDOException $e) {
    header('Location: create.php?error=db');
    exit;
}
?>
