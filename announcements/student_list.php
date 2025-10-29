<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

// Get announcements for classes this student is enrolled in
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name, u.name as teacher_name
    FROM announcements a 
    JOIN classes c ON a.class_id = c.id 
    JOIN users u ON c.teacher_id = u.id
    JOIN enrollments e ON c.id = e.class_id 
    WHERE e.student_id = ? 
    ORDER BY a.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$announcements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - EduClass</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-bullhorn"></i>
                Class Announcements
            </h1>
            <p class="page-subtitle">Stay updated with important information from your teachers</p>
        </div>

        <!-- Announcements Content -->
        <?php if (empty($announcements)): ?>
            <div class="edu-card">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h3 style="margin-bottom: 16px; color: #374151;">No announcements available</h3>
                    <p>Announcements from your teachers will appear here</p>
                </div>
            </div>
        <?php else: ?>
            <div class="announcements-grid">
                <?php foreach ($announcements as $announcement): ?>
                    <div class="announcement-card">
                        <div style="margin-bottom: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                <h3 style="font-size: 18px; font-weight: 600; color: #374151; flex: 1;">
                                    <?= htmlspecialchars($announcement['title']) ?>
                                </h3>
                                <span class="priority-badge priority-<?= $announcement['priority'] ?>">
                                    <?= ucfirst($announcement['priority']) ?>
                                </span>
                            </div>
                            <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                                <span style="background: #eff6ff; color: #1d4ed8; padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                    <?= htmlspecialchars($announcement['class_name']) ?>
                                </span>
                                <span style="background: #f0fdf4; color: #166534; padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($announcement['teacher_name']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <p style="color: #6b7280; margin-bottom: 16px; font-size: 14px; line-height: 1.5;">
                            <?= htmlspecialchars(substr($announcement['content'], 0, 200)) ?>...
                        </p>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #9ca3af; font-size: 12px;">
                                <i class="fas fa-calendar"></i>
                                <?= date('M j, Y g:i A', strtotime($announcement['created_at'])) ?>
                            </span>
                            <a href="view.php?id=<?= $announcement['id'] ?>" class="btn btn-primary">
                                <i class="fas fa-eye"></i>
                                Read More
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Navigation -->
        <div class="nav-links">
            <a href="../dashboard/student.php">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
        </div>
    </div>
</body>
</html>
