<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$material_id = $_GET['id'] ?? 0;

if (!$material_id) {
    die('Invalid material ID');
}

// Check if user has access to this material
if ($_SESSION['role'] === 'teacher') {
    // Teachers can download materials from their own classes
    $stmt = $pdo->prepare("
        SELECT m.*, c.name as class_name 
        FROM materials m 
        JOIN classes c ON m.class_id = c.id 
        WHERE m.id = ? AND c.teacher_id = ?
    ");
    $stmt->execute([$material_id, $_SESSION['user_id']]);
} else {
    // Students can download materials from classes they're enrolled in
    $stmt = $pdo->prepare("
        SELECT m.*, c.name as class_name 
        FROM materials m 
        JOIN classes c ON m.class_id = c.id 
        JOIN enrollments e ON c.id = e.class_id 
        WHERE m.id = ? AND e.student_id = ?
    ");
    $stmt->execute([$material_id, $_SESSION['user_id']]);
}

$material = $stmt->fetch();

if (!$material) {
    die('Material not found or access denied');
}

$file_path = $material['file_path'];

if (!file_exists($file_path)) {
    die('File not found on server');
}

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $material['filename'] . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));

// Clean output buffer
ob_clean();
flush();

// Read and output file
readfile($file_path);
exit;
?>
