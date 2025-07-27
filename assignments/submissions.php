<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$assignment_id = $_GET['id'] ?? '';
if (empty($assignment_id)) {
    header('Location: ../dashboard/teacher.php');
    exit;
}

// Get assignment details and verify teacher owns it
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name 
    FROM assignments a 
    JOIN classes c ON a.class_id = c.id 
    WHERE a.id = ? AND c.teacher_id = ?
");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment = $stmt->fetch();

if (!$assignment) {
    header('Location: ../dashboard/teacher.php');
    exit;
}

// Get all submissions for this assignment
$stmt = $pdo->prepare("
    SELECT s.*, u.name as student_name, u.email as student_email 
    FROM submissions s 
    JOIN users u ON s.student_id = u.id 
    WHERE s.assignment_id = ? 
    ORDER BY s.submitted_at DESC
");
$stmt->execute([$assignment_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions - <?= htmlspecialchars($assignment['title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Teacher</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/teacher.php" class="hover:text-gray-300">Dashboard</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto py-8 px-4">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($assignment['title']) ?></h1>
            <p class="text-gray-600"><?= htmlspecialchars($assignment['class_name']) ?></p>
            <p class="text-sm text-gray-500">Due: <?= date('M j, Y g:i A', strtotime($assignment['deadline'])) ?></p>
        </div>

        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">
                    Submissions (<?= count($submissions) ?>)
                </h3>
            </div>
            
            <?php if (empty($submissions)): ?>
                <div class="p-8 text-center">
                    <div class="text-gray-400 text-5xl mb-4">📝</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No submissions yet</h3>
                    <p class="text-gray-600">Students haven't submitted their assignments yet.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($submissions as $submission): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($submission['student_name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($submission['student_email']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('M j, Y g:i A', strtotime($submission['submitted_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($submission['grade']): ?>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                <?= htmlspecialchars($submission['grade']) ?>/<?= $assignment['max_points'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                Pending
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <a href="download.php?id=<?= $submission['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-900 mr-3">Download</a>
                                        <a href="grade.php?id=<?= $submission['id'] ?>" 
                                           class="text-green-600 hover:text-green-900">Grade</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-6">
            <a href="list.php?class_id=<?= $assignment['class_id'] ?>" 
               class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600">
                ← Back to Assignments
            </a>
        </div>
    </div>
</body>
</html>
