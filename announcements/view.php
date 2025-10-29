<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$announcement_id = $_GET['id'] ?? 0;

// Get announcement details with appropriate access check
if ($_SESSION['role'] === 'teacher') {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name, u.name as teacher_name
        FROM announcements a
        JOIN classes c ON a.class_id = c.id
        JOIN users u ON c.teacher_id = u.id
        WHERE a.id = ? AND c.teacher_id = ?
    ");
    $stmt->execute([$announcement_id, $_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name, u.name as teacher_name
        FROM announcements a
        JOIN classes c ON a.class_id = c.id
        JOIN users u ON c.teacher_id = u.id
        JOIN enrollments e ON c.id = e.class_id
        WHERE a.id = ? AND e.student_id = ?
    ");
    $stmt->execute([$announcement_id, $_SESSION['user_id']]);
}

$announcement = $stmt->fetch();

if (!$announcement) {
    header('Location: ' . ($_SESSION['role'] === 'teacher' ? 'list.php' : 'student_list.php'));
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($announcement['title']) ?> - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation Bar -->
    <nav class="bg-<?= $_SESSION['role'] === 'teacher' ? 'blue' : 'green' ?>-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - <?= ucfirst($_SESSION['role']) ?></h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/<?= $_SESSION['role'] ?>.php" class="hover:text-gray-300">
                        <i class="fas fa-home mr-1"></i> Dashboard
                    </a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6">
                <h1 class="text-3xl font-bold text-gray-900 mb-4">
                    <?= htmlspecialchars($announcement['title']) ?>
                </h1>
                
                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 mb-6">
                    <span class="flex items-center">
                        <i class="fas fa-chalkboard-teacher mr-1"></i>
                        <?= htmlspecialchars($announcement['class_name']) ?>
                    </span>
                    <span class="flex items-center">
                        <i class="fas fa-user mr-1"></i>
                        <?= htmlspecialchars($announcement['teacher_name']) ?>
                    </span>
                    <span class="flex items-center">
                        <i class="fas fa-clock mr-1"></i>
                        <?= date('M j, Y g:i A', strtotime($announcement['created_at'])) ?>
                    </span>
                    <?php if ($announcement['priority'] !== 'normal'): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                            <?= $announcement['priority'] === 'urgent' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' ?>">
                            <i class="fas fa-exclamation-circle mr-1"></i>
                            <?= ucfirst($announcement['priority']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="prose max-w-none text-gray-700">
                    <?= nl2br(htmlspecialchars($announcement['content'])) ?>
                </div>

                <div class="mt-8 flex justify-end">
                    <?php if ($_SESSION['role'] === 'teacher'): ?>
                        <a href="edit.php?id=<?= $announcement['id'] ?>" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 mr-2">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </a>
                    <?php endif; ?>
                    <a href="<?= $_SESSION['role'] === 'teacher' ? 'list.php' : 'student_list.php' ?>" 
                       class="bg-gray-100 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-200">
                        Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>