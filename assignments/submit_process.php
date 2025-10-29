<?php
session_start();
require_once '../config/database.php';



if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

$assignment_id = $_POST['assignment_id'] ?? '';
$comment = trim($_POST['comment'] ?? '');

if (empty($assignment_id)) {
    header('Location: ../dashboard/student.php');
    exit;
}

// Verify assignment exists and student has access
$stmt = $pdo->prepare("
    SELECT a.*, c.id as class_id 
    FROM assignments a 
    JOIN classes c ON a.class_id = c.id 
    JOIN enrollments e ON c.id = e.class_id 
    WHERE a.id = ? AND e.student_id = ?
");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment = $stmt->fetch();

if (!$assignment) {
    header('Location: ../dashboard/student.php');
    exit;
}

// Check if already submitted
$stmt = $pdo->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
if ($stmt->fetch()) {
    header('Location: submit.php?id=' . $assignment_id . '&error=already_submitted');
    exit;
}

// Check deadline
$deadline = new DateTime($assignment['deadline']);
$now = new DateTime();
if ($deadline < $now) {
    header('Location: submit.php?id=' . $assignment_id . '&error=overdue');
    exit;
}

// Handle file upload
if (!isset($_FILES['assignment_file']) || $_FILES['assignment_file']['error'] !== UPLOAD_ERR_OK) {
    header('Location: submit.php?id=' . $assignment_id . '&error=file_upload');
    exit;
}

$file = $_FILES['assignment_file'];
$max_size = 10 * 1024 * 1024; // 10MB

if ($file['size'] > $max_size) {
    header('Location: submit.php?id=' . $assignment_id . '&error=file_size');
    exit;
}

// Create uploads directory if it doesn't exist
$upload_dir = '../uploads/assignments/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate unique filename
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$file_name = 'assignment_' . $assignment_id . '_student_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
$file_path = $upload_dir . $file_name;

if (!move_uploaded_file($file['tmp_name'], $file_path)) {
    header('Location: submit.php?id=' . $assignment_id . '&error=file_move');
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$assignment_id, $_SESSION['user_id'], $file_name, $comment]);
    
    header('Location: list.php?class_id=' . $assignment['class_id'] . '&submitted=1');
    exit;
} catch (PDOException $e) {
    // Delete uploaded file if database insert fails
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    header('Location: submit.php?id=' . $assignment_id . '&error=db');
    exit;
}
?>
