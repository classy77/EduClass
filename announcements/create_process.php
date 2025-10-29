<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $class_id = $_POST['class_id'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    
    // Validation
    if (empty($title) || empty($content) || empty($class_id)) {
        header('Location: create.php?error=' . urlencode("Please fill all required fields."));
        exit;
    }
    
    // Verify teacher owns this class
    $class_check = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND teacher_id = ?");
    $class_check->execute([$class_id, $_SESSION['user_id']]);
    if (!$class_check->fetch()) {
        header('Location: create.php?error=' . urlencode("Invalid class selection."));
        exit;
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Insert announcement
        $stmt = $pdo->prepare("
            INSERT INTO announcements (class_id, title, content, priority, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        if ($stmt->execute([$class_id, $title, $content, $priority, $_SESSION['user_id']])) {
            // Check if notifications table exists before trying to insert
            $check_table = $pdo->query("SHOW TABLES LIKE 'notifications'");
            if ($check_table->rowCount() > 0) {
                // Send notifications to students
                $notify_stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, created_at) 
                    SELECT e.student_id, 'New Announcement', ?, 'announcement', NOW() 
                    FROM enrollments e WHERE e.class_id = ?
                ");
                $notify_stmt->execute(["📢 New announcement: {$title}", $class_id]);
            }
            
            // Commit transaction
            $pdo->commit();
            
            header('Location: list.php?created=1');
            exit;
        } else {
            // Rollback on failure
            $pdo->rollBack();
            header('Location: create.php?error=' . urlencode("Failed to create announcement."));
            exit;
        }
    } catch (PDOException $e) {
        // Rollback on exception
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Log the error for debugging (make sure to have error logging set up)
        error_log("Announcement creation error: " . $e->getMessage());
        header('Location: create.php?error=' . urlencode("Database error occurred. Please try again or contact support."));
        exit;
    }
}

header('Location: create.php');
exit;
?>
