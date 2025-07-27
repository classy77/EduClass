<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

// Fetch student's enrolled classes with teacher names
$stmt = $pdo->prepare("
    SELECT c.*, u.name as teacher_name 
    FROM classes c 
    JOIN enrollments e ON c.id = e.class_id 
    JOIN users u ON c.teacher_id = u.id 
    WHERE e.student_id = ? 
    ORDER BY e.joined_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent announcements from enrolled classes
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name 
    FROM announcements a 
    JOIN classes c ON a.class_id = c.id 
    JOIN enrollments e ON c.id = e.class_id 
    WHERE e.student_id = ? 
    ORDER BY a.created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending assignments (not yet submitted)
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name,
           s.id as submission_id
    FROM assignments a 
    JOIN classes c ON a.class_id = c.id 
    JOIN enrollments e ON c.id = e.class_id 
    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
    WHERE e.student_id = ? 
    AND a.deadline > NOW() 
    AND s.id IS NULL
    ORDER BY a.deadline ASC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$pending_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-green-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Student</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Student'); ?></span>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['joined'])): ?>
            <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                Successfully joined the class!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <?php 
                if ($_GET['error'] === 'notfound') echo 'Class not found. Please check the class code.';
                else echo 'An error occurred. Please try again.';
                ?>
            </div>
        <?php endif; ?>

        <!-- Join Class Section -->
        <div class="mb-8 bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold mb-4">Join a Class</h3>
            <form class="flex gap-4" action="../classes/join_process.php" method="POST">
                <input type="text" name="class_code" placeholder="Enter class code" required
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">
                    Join Class
                </button>
            </form>
        </div>

        <!-- My Classes -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Classes List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-md">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">My Classes</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($classes)): ?>
                            <div class="text-center py-8">
                                <div class="text-gray-400 text-5xl mb-4">📚</div>
                                <h4 class="text-lg font-medium text-gray-900 mb-2">No classes joined yet</h4>
                                <p class="text-gray-600 mb-4">Join your first class using a class code</p>
                                <button onclick="document.querySelector('input[name=class_code]').focus()" 
                                        class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                                    Join Class
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($classes as $class): ?>
                                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                        <div class="flex justify-between items-start">
                                            <div class="flex-1">
                                                <h4 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($class['name']) ?></h4>
                                                <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
                                                <p class="text-sm text-gray-500">Teacher: <?= htmlspecialchars($class['teacher_name']) ?></p>
                                                
                                                <?php if (!empty($class['description'])): ?>
                                                    <p class="text-sm text-gray-700 mt-2"><?= htmlspecialchars($class['description']) ?></p>
                                                <?php endif; ?>
                                                
                                                <div class="text-xs text-gray-500 mt-2">
                                                    Class Code: <span class="font-mono font-bold"><?= htmlspecialchars($class['code']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4 flex flex-wrap gap-2">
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
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Announcements -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Announcements</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($announcements)): ?>
                        <div class="text-center py-4">
                            <div class="text-gray-400 text-2xl mb-2">📢</div>
                            <p class="text-gray-500 text-sm">No announcements yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="border-l-4 border-blue-500 pl-3">
                                    <h5 class="font-medium text-gray-900 text-sm"><?= htmlspecialchars($announcement['title']) ?></h5>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($announcement['class_name']) ?></p>
                                    <p class="text-xs text-gray-400 mt-1"><?= date('M j, Y', strtotime($announcement['created_at'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pending Assignments -->
        <div class="mt-6 bg-white rounded-lg shadow-md">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Pending Assignments</h3>
            </div>
            <div class="p-6">
                <?php if (empty($pending_assignments)): ?>
                    <div class="text-center py-4">
                        <div class="text-gray-400 text-2xl mb-2">✅</div>
                        <p class="text-gray-500 text-sm">No pending assignments</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($pending_assignments as $assignment): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h5 class="font-semibold text-gray-900"><?= htmlspecialchars($assignment['title']) ?></h5>
                                        <p class="text-sm text-gray-600"><?= htmlspecialchars($assignment['class_name']) ?></p>
                                        <p class="text-sm text-gray-700 mt-1"><?= htmlspecialchars($assignment['description']) ?></p>
                                        
                                        <?php 
                                        $deadline = new DateTime($assignment['deadline']);
                                        $now = new DateTime();
                                        $diff = $now->diff($deadline);
                                        $days_left = $deadline > $now ? $diff->days : 0;
                                        ?>
                                        
                                        <div class="mt-2">
                                            <span class="text-xs <?= $days_left <= 1 ? 'text-red-600 font-bold' : 'text-gray-500' ?>">
                                                Due: <?= date('M j, Y g:i A', strtotime($assignment['deadline'])) ?>
                                                <?php if ($days_left > 0): ?>
                                                    (<?= $days_left ?> day<?= $days_left > 1 ? 's' : '' ?> left)
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <a href="../assignments/submit.php?id=<?= $assignment['id'] ?>" 
                                       class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700 ml-4">
                                        Submit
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
