<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $class_id = $_POST['class_id'] ?? '';
    
    // Validation
    if (empty($title) || empty($class_id) || !isset($_FILES['material_file'])) {
        header('Location: upload.php?error=' . urlencode("Please fill all required fields and select a file."));
        exit;
    }
    
    $file = $_FILES['material_file'];
    
    // File validation
    $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
    $max_size = 50 * 1024 * 1024; // 50MB
    
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        header('Location: upload.php?error=' . urlencode("File upload error occurred."));
        exit;
    } elseif ($file['size'] > $max_size) {
        header('Location: upload.php?error=' . urlencode("File size must be less than 50MB."));
        exit;
    } elseif (!in_array($file_ext, $allowed_types)) {
        header('Location: upload.php?error=' . urlencode("File type not allowed."));
        exit;
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = '../uploads/materials/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $filename = time() . '_' . uniqid() . '.' . $file_ext;
    $file_path = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO materials (class_id, title, description, filename, file_path, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if ($stmt->execute([$class_id, $title, $description, $file['name'], $file_path])) {
            header('Location: upload.php?success=1');
            exit;
        } else {
            unlink($file_path); // Remove uploaded file
            header('Location: upload.php?error=' . urlencode("Database error occurred."));
            exit;
        }
    } else {
        header('Location: upload.php?error=' . urlencode("Failed to upload file."));
        exit;
    }
}

header('Location: upload.php');
exit;
?>
