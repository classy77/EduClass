<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$class_id = $_GET['class_id'] ?? '';
if (empty($class_id)) {
    header('Location: ../dashboard/' . $_SESSION['role'] . '.php');
    exit;
}

// Get class info and verify access
if ($_SESSION['role'] === 'teacher') {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$class_id, $_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("SELECT c.* FROM classes c JOIN enrollments e ON c.id = e.class_id WHERE c.id = ? AND e.student_id = ?");
    $stmt->execute([$class_id, $_SESSION['user_id']]);
}

$class = $stmt->fetch();
if (!$class) {
    header('Location: ../dashboard/' . $_SESSION['role'] . '.php');
    exit;
}

// Get assignments for this class
$stmt = $pdo->prepare("SELECT * FROM assignments WHERE class_id = ? ORDER BY deadline ASC");
$stmt->execute([$class_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments - <?= htmlspecialchars($class['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-<?= $_SESSION['role'] === 'teacher' ? 'blue' : 'green' ?>-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - <?= ucfirst($_SESSION['role']) ?></h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/<?= $_SESSION['role'] ?>.php" class="hover:text-gray-300">Dashboard</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-8 px-4">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($class['name']) ?> - Assignments</h1>
            <p class="text-gray-600"><?= htmlspecialchars($class['subject']) ?></p>
        </div>

        <?php if ($_SESSION['role'] === 'teacher'): ?>
            <div class="mb-6">
                <a href="create.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    + Create New Assignment
                </a>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['created'])): ?>
            <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                Assignment created successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                Assignment submitted successfully!
            </div>
        <?php endif; ?>

        <div class="space-y-4">
            <?php if (empty($assignments)): ?>
                <div class="bg-white p-8 rounded-lg shadow text-center">
                    <div class="text-gray-400 text-5xl mb-4">📝</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No assignments yet</h3>
                    <p class="text-gray-600">
                        <?php if ($_SESSION['role'] === 'teacher'): ?>
                            Create your first assignment to get started.
                        <?php else: ?>
                            Your teacher hasn't created any assignments yet.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): ?>
                    <?php
                    $deadline = new DateTime($assignment['deadline']);
                    $now = new DateTime();
                    $is_overdue = $deadline < $now;
                    $days_left = $deadline > $now ? $now->diff($deadline)->days : 0;
                    
                    // For students, check if submitted
                    $submitted = false;
                    if ($_SESSION['role'] === 'student') {
                        $stmt = $pdo->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
                        $stmt->execute([$assignment['id'], $_SESSION['user_id']]);
                        $submitted = $stmt->fetch() ? true : false;
                    }
                    ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <h3 class="text-xl font-semibold text-gray-900 mb-2"><?= htmlspecialchars($assignment['title']) ?></h3>
                                <p class="text-gray-700 mb-3"><?= nl2br(htmlspecialchars($assignment['description'])) ?></p>
                                
                                <div class="flex items-center space-x-4 text-sm">
                                    <span class="<?= $is_overdue ? 'text-red-600 font-bold' : 'text-gray-600' ?>">
                                        Due: <?= $deadline->format('M j, Y g:i A') ?>
                                    </span>
                                    <span class="text-gray-600">Max Points: <?= $assignment['max_points'] ?></span>
                                    <?php if (!$is_overdue && $days_left <= 2): ?>
                                        <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs">
                                            Due soon!
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="ml-4">
                                <?php if ($_SESSION['role'] === 'teacher'): ?>
                                    <a href="submissions.php?id=<?= $assignment['id'] ?>" 
                                       class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700">
                                        View Submissions
                                    </a>
                                <?php else: ?>
                                    <?php if ($submitted): ?>
                                        <span class="bg-green-100 text-green-800 px-3 py-2 rounded text-sm">
                                            ✓ Submitted
                                        </span>
                                    <?php elseif ($is_overdue): ?>
                                        <span class="bg-red-100 text-red-800 px-3 py-2 rounded text-sm">
                                            Overdue
                                        </span>
                                    <?php else: ?>
                                        <a href="submit.php?id=<?= $assignment['id'] ?>" 
                                           class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">
                                            Submit
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
