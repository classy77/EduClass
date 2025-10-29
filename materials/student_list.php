<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

// Debug: Check if student is enrolled in any classes
$enrollment_check = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
$enrollment_check->execute([$_SESSION['user_id']]);
$enrollment_count = $enrollment_check->fetch()['count'];

// Get materials for classes this student is enrolled in
$stmt = $pdo->prepare("
    SELECT m.*, c.name as class_name, u.name as teacher_name
    FROM materials m 
    JOIN classes c ON m.class_id = c.id 
    JOIN users u ON c.teacher_id = u.id
    JOIN enrollments e ON c.id = e.class_id 
    WHERE e.student_id = ? 
    ORDER BY m.uploaded_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$materials = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Materials - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation Bar -->
    <nav class="bg-green-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Student</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/student.php" class="hover:text-gray-300">
                        <i class="fas fa-home mr-1"></i> Dashboard
                    </a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-2 mb-2">
                <i class="fas fa-book-open text-green-600"></i>
                Study Materials
            </h1>
            <p class="text-lg text-gray-600">Access resources shared by your teachers</p>
        </div>

        <!-- Debug Info (remove in production) -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg">
            <p class="font-semibold text-blue-700 mb-2">Debug Info:</p>
            <p class="text-blue-600">Student ID: <?= $_SESSION['user_id'] ?></p>
            <p class="text-blue-600">Enrolled in <?= $enrollment_count ?> classes</p>
            <p class="text-blue-600">Found <?= count($materials) ?> materials</p>
            <?php if ($enrollment_count == 0): ?>
                <p class="text-red-600 font-semibold mt-2"><i class="fas fa-exclamation-triangle mr-1"></i> Issue: You are not enrolled in any classes!</p>
                <a href="../classes/join.php" class="inline-block mt-2 bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    <i class="fas fa-plus mr-1"></i> Join a Class
                </a>
            <?php endif; ?>
        </div>

        <!-- Materials Content -->
        <?php if ($enrollment_count == 0): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <div class="text-gray-400 text-5xl mb-4">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Not enrolled in any classes</h3>
                <p class="text-gray-600 mb-8">You need to join a class first to access study materials</p>
                <a href="../classes/join.php" class="inline-block bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700 transition">
                    <i class="fas fa-plus mr-2"></i>Join a Class
                </a>
            </div>
        <?php elseif (empty($materials)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <div class="text-gray-400 text-5xl mb-4">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-700 mb-4">No study materials available</h3>
                <p class="text-gray-600">Your teachers haven't uploaded any materials yet</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($materials as $material): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition duration-200">
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">
                                <?= htmlspecialchars($material['title']) ?>
                            </h3>
                            <div class="flex flex-wrap gap-2 mb-3">
                                <span class="bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-sm font-medium flex items-center">
                                    <i class="fas fa-chalkboard-teacher mr-1"></i>
                                    <?= htmlspecialchars($material['class_name']) ?>
                                </span>
                                <span class="bg-green-50 text-green-700 px-3 py-1 rounded-full text-sm font-medium flex items-center">
                                    <i class="fas fa-user mr-1"></i>
                                    <?= htmlspecialchars($material['teacher_name']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($material['description']): ?>
                            <p class="text-gray-600 text-sm mb-4 line-clamp-3">
                                <?= htmlspecialchars($material['description']) ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="flex items-center text-gray-500 text-sm mb-4">
                            <i class="fas fa-file-alt mr-2"></i>
                            <span class="truncate"><?= htmlspecialchars($material['filename']) ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                            <span class="text-gray-500 text-sm flex items-center">
                                <i class="fas fa-calendar mr-1"></i>
                                <?= date('M j, Y', strtotime($material['uploaded_at'])) ?>
                            </span>
                            <a href="download.php?id=<?= $material['id'] ?>" 
                               class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 transition flex items-center text-sm">
                                <i class="fas fa-download mr-1"></i>
                                Download
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Bottom Navigation -->
        <div class="mt-8 flex justify-center gap-4">
            <a href="../dashboard/student.php" class="flex items-center text-gray-600 hover:text-green-600">
                <i class="fas fa-home mr-2"></i>
                Dashboard
            </a>
            <a href="../classes/join.php" class="flex items-center text-gray-600 hover:text-green-600">
                <i class="fas fa-plus mr-2"></i>
                Join Class
            </a>
        </div>
    </div>
</body>
</html>
