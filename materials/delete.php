<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$material_id = $_GET['id'] ?? 0;

if (!$material_id) {
    header('Location: list.php');
    exit;
}

// Check if this material belongs to teacher's class
$stmt = $pdo->prepare("
    SELECT m.*, c.name as class_name 
    FROM materials m 
    JOIN classes c ON m.class_id = c.id 
    WHERE m.id = ? AND c.teacher_id = ?
");
$stmt->execute([$material_id, $_SESSION['user_id']]);
$material = $stmt->fetch();

if (!$material) {
    header('Location: list.php');
    exit;
}

// Delete file from server
if (file_exists($material['file_path'])) {
    unlink($material['file_path']);
}

// Delete from database
$stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
$stmt->execute([$material_id]);

header('Location: list.php?deleted=1');
exit;
?>
