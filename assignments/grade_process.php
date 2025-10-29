<?php
session_start();
require_once '../config/database.php';

// Only teachers can grade
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard/teacher.php');
    exit;
}

$submission_id = $_POST['submission_id'] ?? '';
$grade = trim($_POST['grade'] ?? '');
$feedback = trim($_POST['feedback'] ?? '');

if (empty($submission_id)) {
    header('Location: ../dashboard/teacher.php');
    exit;
}

// Get submission and verify teacher owns the assignment
$stmt = $pdo->prepare("
    SELECT s.*, a.max_points, c.teacher_id 
    FROM submissions s 
    JOIN assignments a ON s.assignment_id = a.id 
    JOIN classes c ON a.class_id = c.id 
    WHERE s.id = ?
");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch();

if (!$submission || $submission['teacher_id'] != $_SESSION['user_id']) {
    header('Location: grade.php?id=' . $submission_id . '&error=unauthorized');
    exit;
}

// Validate grade
$errors = [];
if (empty($grade)) {
    $errors[] = 'Grade is required.';
} elseif (!is_numeric($grade)) {
    $errors[] = 'Grade must be a number.';
} elseif ($grade < 0 || $grade > $submission['max_points']) {
    $errors[] = "Grade must be between 0 and {$submission['max_points']}.";
}

if (!empty($errors)) {
    $error_msg = implode(' ', $errors);
    header('Location: grade.php?id=' . $submission_id . '&error=' . urlencode($error_msg));
    exit;
}

try {
    // Update grade and feedback
    $stmt = $pdo->prepare("
        UPDATE submissions 
        SET grade = ?, feedback = ?, graded_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$grade, $feedback, $submission_id]);
    
    // Redirect back to grade page with success message
    header('Location: grade.php?id=' . $submission_id . '&success=1');
    exit;
    
} catch (PDOException $e) {
    header('Location: grade.php?id=' . $submission_id . '&error=database_error');
    exit;
}
?>
