<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

$id = $_POST['id'] ?? 0;
$class_id = $_POST['class_id'] ?? '';
$title = $_POST['title'] ?? '';
$content = $_POST['content'] ?? '';
$priority = $_POST['priority'] ?? 'normal';

// Validate inputs
if (empty($id) || empty($class_id) || empty($title) || empty($content)) {
    header('Location: edit.php?id=' . $id . '&error=missing_fields');
    exit;
}

// Verify announcement belongs to teacher's class
$stmt = $pdo->prepare("
    SELECT a.id 
    FROM announcements a
    JOIN classes c ON a.class_id = c.id
    WHERE a.id = ? AND c.teacher_id = ?
");
$stmt->execute([$id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    header('Location: list.php');
    exit;
}

// Update announcement
$stmt = $pdo->prepare("
    UPDATE announcements 
    SET class_id = ?, title = ?, content = ?, priority = ?
    WHERE id = ?
");

try {
    $stmt->execute([$class_id, $title, $content, $priority, $id]);
    header('Location: list.php?updated=1');
} catch (PDOException $e) {
    header('Location: edit.php?id=' . $id . '&error=db_error');
}
exit;
?>