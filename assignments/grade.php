<?php
session_start();
require_once '../config/database.php';

// Only teachers can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$submission_id = $_GET['id'] ?? null;
if (!$submission_id) {
    header('Location: ../dashboard/teacher.php');
    exit();
}

// Fetch submission details along with assignment and student info
$stmt = $pdo->prepare("
    SELECT s.*, a.title AS assignment_title, a.max_points, u.name AS student_name, u.email AS student_email, c.name AS class_name, a.class_id
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN users u ON s.student_id = u.id
    JOIN classes c ON a.class_id = c.id
    WHERE s.id = ? AND c.teacher_id = ?
");
$stmt->execute([$submission_id, $_SESSION['user_id']]);
$submission = $stmt->fetch();

if (!$submission) {
    echo "Submission not found or you do not have permission.";
    exit();
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grade = trim($_POST['grade'] ?? '');
    $feedback = trim($_POST['feedback'] ?? '');

    // Validate grade
    if ($grade === '') {
        $errors[] = "Grade is required.";
    } elseif (!is_numeric($grade) || $grade < 0 || $grade > $submission['max_points']) {
        $errors[] = "Grade must be a number between 0 and {$submission['max_points']}.";
    }

    if (empty($errors)) {
        // Update grade and feedback
        $stmt = $pdo->prepare("
            UPDATE submissions
            SET grade = ?, feedback = ?, graded_at = NOW()
            WHERE id = ?
        ");
        if ($stmt->execute([$grade, $feedback, $submission_id])) {
            $success = "Grade updated successfully.";
            // Refresh submission data
            $stmt = $pdo->prepare("
                SELECT s.*, a.title AS assignment_title, a.max_points, u.name AS student_name, u.email AS student_email, c.name AS class_name, a.class_id
                FROM submissions s
                JOIN assignments a ON s.assignment_id = a.id
                JOIN users u ON s.student_id = u.id
                JOIN classes c ON a.class_id = c.id
                WHERE s.id = ? AND c.teacher_id = ?
            ");
            $stmt->execute([$submission_id, $_SESSION['user_id']]);
            $submission = $stmt->fetch();
        } else {
            $errors[] = "Failed to update grade. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Grade Submission - EduClass</title>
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
                <a href="submissions.php?id=<?= $submission['assignment_id'] ?>" class="hover:text-gray-300">Back to Submissions</a>
                <a href="../logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="max-w-2xl mx-auto py-10 px-4">
    <h2 class="text-3xl font-semibold mb-4">Grade Submission</h2>

    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h3 class="text-xl font-bold mb-2"><?= htmlspecialchars($submission['assignment_title']) ?></h3>
        <p class="text-gray-600 mb-1"><strong>Class:</strong> <?= htmlspecialchars($submission['class_name']) ?></p>
        <p class="text-gray-600 mb-1"><strong>Student:</strong> <?= htmlspecialchars($submission['student_name']) ?> (<?= htmlspecialchars($submission['student_email']) ?>)</p>
        <p class="text-gray-600 mb-3"><strong>Submitted At:</strong> <?= date('M d, Y, h:i A', strtotime($submission['submitted_at'])) ?></p>
        <p class="mb-3"><strong>Submission File:</strong> <a href="../uploads/assignments/<?= urlencode($submission['file_path']) ?>" target="_blank" class="text-blue-600 hover:underline">Download</a></p>
        <p class="mb-3"><strong>Student Comment:</strong><br><?= nl2br(htmlspecialchars($submission['comment'])) ?></p>
    </div>

    <?php if ($errors): ?>
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc pl-5">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-6 rounded-lg shadow-md">
        <div class="mb-4">
            <label class="block mb-1 font-semibold" for="grade">Grade (Max <?= htmlspecialchars($submission['max_points']) ?>):</label>
            <input type="number" id="grade" name="grade" min="0" max="<?= htmlspecialchars($submission['max_points']) ?>" value="<?= htmlspecialchars($submission['grade'] ?? '') ?>" required class="w-full border border-gray-300 rounded px-3 py-2" />
        </div>
        <div class="mb-4">
            <label class="block mb-1 font-semibold" for="feedback">Feedback:</label>
            <textarea id="feedback" name="feedback" rows="4" class="w-full border border-gray-300 rounded px-3 py-2"><?= htmlspecialchars($submission['feedback'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="bg-blue-600 text-white px-5 py-3 rounded hover:bg-blue-700">Submit Grade</button>
    </form>

    <div class="mt-4">
        <a href="submissions.php?id=<?= $submission['assignment_id'] ?>" class="text-blue-600 hover:underline">← Back to Submissions</a>
    </div>
</div>
</body>
</html>
