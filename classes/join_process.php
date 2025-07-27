<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

$class_code = strtoupper(trim($_POST['class_code'] ?? ''));
$student_id = $_SESSION['user_id'];

if (empty($class_code)) {
    header('Location: join.php?error=empty');
    exit;
}

try {
    // Find class by code
    $stmt = $pdo->prepare("SELECT id FROM classes WHERE code = ?");
    $stmt->execute([$class_code]);
    $class = $stmt->fetch();

    if (!$class) {
        header('Location: join.php?error=notfound');
        exit;
    }

    // Check if already enrolled
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
    $stmt->execute([$student_id, $class['id']]);
    if ($stmt->fetch()) {
        header('Location: join.php?error=already_enrolled');
        exit;
    }

    // Enroll student in class
    $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
    $stmt->execute([$student_id, $class['id']]);

    header('Location: ../dashboard/student.php?joined=1');
    exit;

} catch (PDOException $e) {
    header('Location: join.php?error=dberror');
    exit;
}
?>
