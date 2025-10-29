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

// Get enrolled students
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, e.joined_at 
    FROM users u 
    JOIN enrollments e ON u.id = e.student_id 
    WHERE e.class_id = ? AND u.role = 'student' 
    ORDER BY e.joined_at ASC
");
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrolled Students - <?= htmlspecialchars($class['name']) ?></title>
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
                    <a href="list.php" class="hover:text-gray-300">My Classes</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-8 px-4">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($class['name']) ?></h1>
            <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
            <p class="text-sm text-gray-500">Class Code: <span class="font-mono font-bold"><?= htmlspecialchars($class['code']) ?></span></p>
        </div>

        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">
                    Enrolled Students (<?= count($students) ?>)
                </h3>
            </div>
            
            <?php if (empty($students)): ?>
                <div class="p-8 text-center">
                    <div class="text-gray-400 text-5xl mb-4">👥</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No students enrolled yet</h3>
                    <p class="text-gray-600">Share your class code <strong><?= htmlspecialchars($class['code']) ?></strong> with students so they can join.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Student Name
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Email
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Joined Date
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($students as $student): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($student['name']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-500">
                                            <?= htmlspecialchars($student['email']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-500">
                                            <?= date('M j, Y', strtotime($student['joined_at'])) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <a href="../grades/view.php?student_id=<?= $student['id'] ?>&class_id=<?= $class_id ?>" 
                                           class="text-blue-600 hover:text-blue-900 mr-3">View Grades</a>
                                        <a href="remove_student.php?student_id=<?= $student['id'] ?>&class_id=<?= $class_id ?>" 
                                           onclick="return confirm('Remove this student from the class?')"
                                           class="text-red-600 hover:text-red-900">Remove</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-6">
            <a href=" ../dashboard/teacher.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600">
                ← Back to My Classes
            </a>
        </div>
    </div>
</body>
</html>
