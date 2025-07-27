



<?php
// classes/create_process.php

session_start();
require_once '../config/database.php';

// Only allow logged-in teachers to create a class
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Validate posted data
$class_name = trim($_POST['class_name'] ?? '');
$subject    = trim($_POST['subject'] ?? '');
$description = trim($_POST['description'] ?? '');

// Basic server-side input checks
if ($class_name === '' || $subject === '') {
    // Optionally, you can redirect back with an error
    header('Location: create.php?error=empty');
    exit();
}

// Generate a random, unique class code (8 uppercase hex chars)
$code = strtoupper(bin2hex(random_bytes(4)));
$teacher_id = $_SESSION['user_id'];

try {
    // Insert class into database
    $stmt = $pdo->prepare(
        "INSERT INTO classes (name, subject, description, teacher_id, code)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$class_name, $subject, $description, $teacher_id, $code]);

    // Optionally, redirect to the list of teacher's classes or dashboard
    header('Location: ../dashboard/teacher.php?created=1');
    exit();

} catch (PDOException $e) {
    // Error handling
    // You could show error in a real app, but don't output raw SQL errors to users!
    header('Location: create.php?error=dberror');
    exit();
}
?>
