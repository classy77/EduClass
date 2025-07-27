<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$class_id = $_POST['class_id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$deadline = $_POST['deadline'] ?? '';
$max_points = $_POST['max_points'] ?? 100;

// Validate input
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
    $stmt = $pdo->prepare("INSERT INTO assignments (class_id, title, description, deadline, max_points) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$class_id, $title, $description, $deadline, $max_points]);
    
    header('Location: list.php?class_id=' . $class_id . '&created=1');
    exit;
} catch (PDOException $e) {
    header('Location: create.php?error=db');
    exit;
}
?>
