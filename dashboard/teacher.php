<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in as teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

// Fetch teacher's classes from database
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Teacher</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Teacher'); ?></span>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Dashboard Header -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>
            <p class="text-gray-600">Manage your classes, assignments, and students</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['created'])): ?>
            <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                Class created successfully!
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <a href="../classes/create.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <div class="text-blue-600 text-3xl mb-2">📚</div>
                    <h3 class="text-lg font-semibold">Create Class</h3>
                    <p class="text-gray-600 text-sm">Start a new class</p>
                </div>
            </a>
            
            <a href="../assignments/create.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <div class="text-green-600 text-3xl mb-2">📝</div>
                    <h3 class="text-lg font-semibold">Create Assignment</h3>
                    <p class="text-gray-600 text-sm">Add new assignment</p>
                </div>
            </a>
            
            <a href="../materials/upload.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <div class="text-purple-600 text-3xl mb-2">📄</div>
                    <h3 class="text-lg font-semibold">Upload Materials</h3>
                    <p class="text-gray-600 text-sm">Share study resources</p>
                </div>
            </a>
            
            <a href="../announcements/create.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <div class="text-orange-600 text-3xl mb-2">📢</div>
                    <h3 class="text-lg font-semibold">Post Announcement</h3>
                    <p class="text-gray-600 text-sm">Notify students</p>
                </div>
            </a>
        </div>

        <!-- My Classes Section -->
        <div class="bg-white shadow-md rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">My Classes</h3>
            </div>
            <div class="p-6">
                <?php if (empty($classes)): ?>
                    <div class="text-center py-8">
                        <div class="text-gray-400 text-5xl mb-4">📚</div>
                        <h4 class="text-lg font-medium text-gray-900 mb-2">No classes yet</h4>
                        <p class="text-gray-600 mb-4">Create your first class to get started</p>
                        <a href="../classes/create.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                            Create Class
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($classes as $class): ?>
                            <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h4 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($class['name']) ?></h4>
                                        <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
                                    </div>
                                </div>
                                
                                <?php if (!empty($class['description'])): ?>
                                    <p class="text-gray-700 text-sm mb-4"><?= htmlspecialchars($class['description']) ?></p>
                                <?php endif; ?>
                                
                                <div class="bg-gray-50 rounded p-3 mb-4">
                                    <p class="text-xs text-gray-500 mb-1">Class Code</p>
                                    <p class="font-mono text-lg font-bold text-blue-600"><?= htmlspecialchars($class['code']) ?></p>
                                </div>
                                
                                <div class="text-xs text-gray-500 mb-4">
                                    Created: <?= date('M j, Y', strtotime($class['created_at'])) ?>
                                </div>
                                
                                <div class="flex flex-wrap gap-2">
                                    <a href="../classes/edit.php?id=<?= $class['id'] ?>" 
                                       class="bg-yellow-500 text-white px-3 py-1 rounded text-sm hover:bg-yellow-600">
                                        Edit
                                    </a>
                                    <a href="../classes/students.php?id=<?= $class['id'] ?>" 
                                       class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                        Students
                                    </a>
                                    <a href="../classes/delete.php?id=<?= $class['id'] ?>" 
                                       onclick="return confirm('Are you sure you want to delete this class?')"
                                       class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
