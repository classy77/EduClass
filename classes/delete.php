<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHPWebPage.php to edit this template
-->
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$class_id = $_GET['id'] ?? '';
if (empty($class_id)) {
    header('Location: ../dashboard/teacher.php');
    exit;
}

// Get class details and verify teacher owns it
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: ../dashboard/teacher.php?error=not_found');
    exit;
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Delete all related data first (to maintain referential integrity)
        $stmt = $pdo->prepare("DELETE FROM submissions WHERE assignment_id IN (SELECT id FROM assignments WHERE class_id = ?)");
        $stmt->execute([$class_id]);
        
        $stmt = $pdo->prepare("DELETE FROM assignments WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        $stmt = $pdo->prepare("DELETE FROM materials WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        // Finally delete the class
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$class_id, $_SESSION['user_id']]);
        
        $pdo->commit();
        header('Location: ../dashboard/teacher.php?deleted=1');
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        header('Location: delete.php?id=' . $class_id . '&error=dberror');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Class - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-md mx-auto py-12 px-4">
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Delete Class</h2>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    Database error occurred. Please try again.
                </div>
            <?php endif; ?>
            
            <div class="mb-6">
                <p class="text-gray-700 mb-4">Are you sure you want to delete this class?</p>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="font-semibold"><?= htmlspecialchars($class['name']) ?></h3>
                    <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
                    <p class="text-sm text-gray-500">Code: <?= htmlspecialchars($class['code']) ?></p>
                </div>
                <p class="text-red-600 text-sm mt-4">
                    <strong>Warning:</strong> This will permanently delete all assignments, announcements, 
                    materials, and student enrollments associated with this class.
                </p>
            </div>
            
            <form method="POST" class="flex gap-4">
                <button type="submit" 
                        class="flex-1 bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700">
                    Delete Class
                </button>
                <a href="../dashboard/teacher.php" 
                   class="flex-1 text-center bg-gray-300 text-gray-700 py-2 px-4 rounded-md hover:bg-gray-400">
                    Cancel
                </a>
            </form>
        </div>
    </div>
</body>
</html>

