<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = $_SESSION['role'];

if ($role === 'teacher') {
    // Get teacher's classes
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(e.id) as student_count 
        FROM classes c 
        LEFT JOIN enrollments e ON c.id = e.class_id 
        WHERE c.teacher_id = ? 
        GROUP BY c.id 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    // Get student's enrolled classes
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as teacher_name 
        FROM classes c 
        JOIN enrollments e ON c.id = e.class_id 
        JOIN users u ON c.teacher_id = u.id 
        WHERE e.student_id = ? 
        ORDER BY e.joined_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}

$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-<?= $role === 'teacher' ? 'blue' : 'green' ?>-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - <?= ucfirst($role) ?></h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/<?= $role ?>.php" class="hover:text-gray-300">Dashboard</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto py-8 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900">
                <?= $role === 'teacher' ? 'My Classes' : 'Enrolled Classes' ?>
            </h2>
            <?php if ($role === 'teacher'): ?>
                <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    + Create New Class
                </a>
            <?php else: ?>
                <a href="join.php" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                    + Join Class
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($classes)): ?>
            <div class="bg-white p-8 rounded-lg shadow text-center">
                <div class="text-gray-400 text-5xl mb-4">📚</div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">
                    <?= $role === 'teacher' ? 'No classes created yet' : 'No classes joined yet' ?>
                </h3>
                <p class="text-gray-600 mb-4">
                    <?= $role === 'teacher' ? 'Create your first class to get started.' : 'Join your first class using a class code.' ?>
                </p>
                <a href="<?= $role === 'teacher' ? 'create.php' : 'join.php' ?>" 
                   class="bg-<?= $role === 'teacher' ? 'blue' : 'green' ?>-600 text-white px-4 py-2 rounded-md hover:bg-<?= $role === 'teacher' ? 'blue' : 'green' ?>-700">
                    <?= $role === 'teacher' ? 'Create Class' : 'Join Class' ?>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($classes as $class): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                        <div class="mb-4">
                            <h3 class="text-xl font-semibold text-gray-900 mb-1"><?= htmlspecialchars($class['name']) ?></h3>
                            <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
                            <?php if ($role === 'student'): ?>
                                <p class="text-sm text-gray-500">Teacher: <?= htmlspecialchars($class['teacher_name']) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($class['description'])): ?>
                            <p class="text-gray-700 text-sm mb-4"><?= htmlspecialchars($class['description']) ?></p>
                        <?php endif; ?>

                        <div class="bg-gray-50 rounded p-3 mb-4">
                            <p class="text-xs text-gray-500 mb-1">Class Code</p>
                            <p class="font-mono text-lg font-bold text-<?= $role === 'teacher' ? 'blue' : 'green' ?>-600">
                                <?= htmlspecialchars($class['code']) ?>
                            </p>
                        </div>

                        <?php if ($role === 'teacher' && isset($class['student_count'])): ?>
                            <p class="text-sm text-gray-600 mb-4">
                                <?= $class['student_count'] ?> student<?= $class['student_count'] != 1 ? 's' : '' ?> enrolled
                            </p>
                        <?php endif; ?>

                        <div class="text-xs text-gray-500 mb-4">
                            <?= $role === 'teacher' ? 'Created' : 'Joined' ?>: 
                            <?= date('M j, Y', strtotime($class[$role === 'teacher' ? 'created_at' : 'joined_at'] ?? $class['created_at'])) ?>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <?php if ($role === 'teacher'): ?>
                                <a href="edit.php?id=<?= $class['id'] ?>" 
                                   class="bg-yellow-500 text-white px-3 py-1 rounded text-sm hover:bg-yellow-600">
                                    Edit
                                </a>
                                <a href="students.php?id=<?= $class['id'] ?>" 
                                   class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                    Students
                                </a>
                                <a href="delete.php?id=<?= $class['id'] ?>" 
                                   class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                                    Delete
                                </a>
                            <?php else: ?>
                                <a href="../announcements/list.php?class_id=<?= $class['id'] ?>" 
                                   class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                    Announcements
                                </a>
                                <a href="../materials/list.php?class_id=<?= $class['id'] ?>" 
                                   class="bg-purple-600 text-white px-3 py-1 rounded text-sm hover:bg-purple-700">
                                    Materials
                                </a>
                                <a href="../assignments/list.php?class_id=<?= $class['id'] ?>" 
                                   class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700">
                                    Assignments
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
