<?php
session_start();
require_once '../config/database.php';

// Require teacher authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

// Get student ID
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$student_id) {
    header('Location: ../dashboard/teacher.php?error=student_not_found');
    exit;
}

// Query student info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
if (!$student) {
    header('Location: ../dashboard/teacher.php?error=student_not_found');
    exit;
}

// Get enrolled classes
$stmt = $pdo->prepare("
    SELECT c.*, e.joined_at
    FROM classes c
    JOIN enrollments e ON c.id = e.class_id
    WHERE e.student_id = ?
    ORDER BY e.joined_at DESC
");
$stmt->execute([$student_id]);
$classes = $stmt->fetchAll();

// Get assignment submissions & stats
$stmt = $pdo->prepare("
    SELECT a.title, a.deadline, c.name as class_name, s.grade, s.submitted_at, s.feedback
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
    WHERE a.class_id IN (
        SELECT class_id FROM enrollments WHERE student_id = ?
    )
    ORDER BY a.deadline DESC
");
$stmt->execute([$student_id, $student_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_assignments = count($submissions);
$submitted = $graded = 0;
$total_grade = 0.0;
foreach ($submissions as $row) {
    if ($row['submitted_at']) $submitted++;
    if ($row['grade'] !== null && $row['grade'] !== '') {
        $graded++;
        $total_grade += floatval($row['grade']);
    }
}
$avg_grade = $graded ? round($total_grade / $graded, 2) : null;
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($student['name']) ?> - Student Profile | EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#2563eb',
                            600: '#1d4ed8',
                        },
                        success: {
                            500: '#22c55e',
                            600: '#16a34a',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-blue-100 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 text-gray-900 dark:text-gray-100 antialiased">

<nav class="bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-lg sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <div class="flex items-center gap-3">
                <svg class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253 m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="font-bold text-lg tracking-tight">EduClass</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="../dashboard/teacher.php" class="hover:text-blue-100 text-sm">Dashboard</a>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-700 px-4 py-2 rounded-md text-white text-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="max-w-4xl mx-auto mt-10 px-4 sm:px-6 lg:px-8">
    <section class="bg-white dark:bg-gray-800 shadow-lg rounded-xl p-8 ring-1 ring-blue-100 dark:ring-white/10 mb-10">
        <div class="flex flex-col md:flex-row gap-8">
            <div class="flex-shrink-0 flex flex-col items-center md:items-start gap-4">
                <div class="rounded-full bg-brand-500 h-20 w-20 flex items-center justify-center text-3xl text-white font-bold uppercase select-none">
                    <?= htmlspecialchars(strtoupper(substr($student['name'],0,2))) ?>
                </div>
                <div>
                    <div class="text-xl font-bold"><?= htmlspecialchars($student['name']) ?></div>
                    <div class="text-gray-500 dark:text-gray-400 text-sm"><?= htmlspecialchars($student['email']) ?></div>
                    <div class="mt-2 rounded px-2 py-1 text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-200 w-max">
                        Student
                    </div>
                </div>
                <div class="text-sm text-gray-400 mt-2">Joined: <?= date('M j, Y', strtotime($student['created_at'])) ?></div>
            </div>
            <div class="flex-1">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center mb-6">
                    <div>
                        <div class="text-2xl font-bold"><?= count($classes) ?></div>
                        <div class="text-xs text-gray-500">Classes</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold"><?= $total_assignments ?></div>
                        <div class="text-xs text-gray-500">Assignments</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold"><?= $submitted ?></div>
                        <div class="text-xs text-gray-500">Submitted</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold">
                            <?= $avg_grade !== null ? $avg_grade.'%' : '-' ?>
                        </div>
                        <div class="text-xs text-gray-500">Avg. Grade</div>
                    </div>
                </div>
                <div>
                    <h2 class="font-semibold text-lg mb-3">Enrolled Classes</h2>
                    <?php if ($classes): ?>
                        <ul class="list-disc pl-6 text-sm space-y-1">
                            <?php foreach($classes as $class): ?>
                                <li>
                                    <span class="font-medium"><?= htmlspecialchars($class['name']) ?></span>
                                    <span class="text-gray-400"> (Joined: <?= date('M j, Y', strtotime($class['joined_at'])) ?>)</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-gray-400">No classes enrolled.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Assignments List -->
    <section class="bg-white dark:bg-gray-800 shadow-lg rounded-xl p-8 ring-1 ring-blue-100 dark:ring-white/10">
        <div class="mb-5">
            <h2 class="font-semibold text-lg">Assignment History</h2>
        </div>
        <div>
        <?php if ($submissions): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-blue-50 dark:bg-blue-900/50">
                        <tr>
                            <th class="px-4 py-2 text-left font-bold">Assignment</th>
                            <th class="px-4 py-2 text-left">Class</th>
                            <th class="px-4 py-2 text-left">Deadline</th>
                            <th class="px-4 py-2 text-left">Submitted</th>
                            <th class="px-4 py-2 text-left">Grade</th>
                            <th class="px-4 py-2 text-left">Feedback</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium"><?= htmlspecialchars($sub['title']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($sub['class_name']) ?></td>
                            <td class="px-4 py-2"><?= $sub['deadline'] ? date('M j, Y', strtotime($sub['deadline'])) : '-' ?></td>
                            <td class="px-4 py-2"><?= $sub['submitted_at'] ? date('M j, Y', strtotime($sub['submitted_at'])) : '<span class="text-red-600 dark:text-red-400">—</span>'; ?></td>
                            <td class="px-4 py-2">
                                <?php if ($sub['grade'] !== null && $sub['grade'] !== ''): ?>
                                    <span class="inline-block px-2 py-1 rounded-full
                                        <?php
                                            if ($sub['grade'] >= 90) echo 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
                                            else if ($sub['grade'] >= 75) echo 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
                                            else if ($sub['grade'] >= 60) echo 'bg-yellow-100 text-yellow-900 dark:bg-yellow-900/30 dark:text-yellow-300';
                                            else echo 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
                                        ?>">
                                        <?= htmlspecialchars($sub['grade']) ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2">
                                <?= $sub['feedback'] ? htmlspecialchars($sub['feedback']) : '<span class="text-gray-400">-</span>'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-gray-400">No assignments found.</div>
        <?php endif; ?>
        </div>
    </section>
    <div class="pt-6 flex gap-3 justify-end">
        <a href="../dashboard/teacher.php" class="inline-flex bg-gray-200 hover:bg-gray-300 text-gray-700 px-5 py-2 rounded-lg font-medium items-center gap-2 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-900">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7m-7-7v18"/></svg>
            Dashboard
        </a>
    </div>
</main>
</body>
</html>
