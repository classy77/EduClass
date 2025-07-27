<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$class_id = $_POST['class_id'] ?? '';
$class_name = trim($_POST['class_name'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($class_id) || empty($class_name) || empty($subject)) {
    header('Location: edit.php?id=' . $class_id . '&error=empty');
    exit;
}

try {
    // Verify teacher owns the class and update it
    $stmt = $pdo->prepare("UPDATE classes SET name = ?, subject = ?, description = ? WHERE id = ? AND teacher_id = ?");
    $result = $stmt->execute([$class_name, $subject, $description, $class_id, $_SESSION['user_id']]);
    
    if ($stmt->rowCount() > 0) {
        header('Location: ../dashboard/teacher.php?updated=1');
    } else {
        header('Location: edit.php?id=' . $class_id . '&error=not_found');
    }
    exit;
} catch (PDOException $e) {
    header('Location: edit.php?id=' . $class_id . '&error=dberror');
    exit;
}
?>
