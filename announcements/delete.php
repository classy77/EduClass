<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$announcement_id = $_GET['id'] ?? 0;

// Verify announcement belongs to teacher's class
$stmt = $pdo->prepare("
    SELECT a.id 
    FROM announcements a
    JOIN classes c ON a.class_id = c.id
    WHERE a.id = ? AND c.teacher_id = ?
");
$stmt->execute([$announcement_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    header('Location: list.php');
    exit;
}

// Delete announcement
$stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
$stmt->execute([$announcement_id]);

header('Location: list.php?deleted=1');
exit;
?>