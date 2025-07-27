<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

$assignment_id = $_GET['id'] ?? '';
if (empty($assignment_id)) {
    header('Location: ../dashboard/student.php');
    exit;
}

// Get assignment details and verify student has access
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name 
    FROM assignments a 
    JOIN classes c ON a.class_id = c.id 
    JOIN enrollments e ON c.id = e.class_id 
    WHERE a.id = ? AND e.student_id = ?
");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment = $stmt->fetch();

if (!$assignment) {
    header('Location: ../dashboard/student.php');
    exit;
}

// Check if already submitted
$stmt = $pdo->prepare("SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$existing_submission = $stmt->fetch();

// Check if deadline passed
$deadline = new DateTime($assignment['deadline']);
$now = new DateTime();
$is_overdue = $deadline < $now;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Assignment - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-green-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Student</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/student.php" class="hover:text-gray-300">Dashboard</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-2xl mx-auto py-12 px-4">
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Submit Assignment</h2>
            
            <div class="bg-gray-50 p-4 rounded-lg mb-6">
                <h3 class="font-semibold text-gray-900"><?= htmlspecialchars($assignment['title']) ?></h3>
                <p class="text-gray-600 text-sm"><?= htmlspecialchars($assignment['class_name']) ?></p>
                <p class="text-gray-700 mt-2"><?= nl2br(htmlspecialchars($assignment['description'])) ?></p>
                <p class="text-sm <?= $is_overdue ? 'text-red-600 font-bold' : 'text-gray-600' ?> mt-2">
                    Due: <?= $deadline->format('M j, Y g:i A') ?>
                </p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <?php 
                    switch($_GET['error']) {
                        case 'already_submitted': echo 'You have already submitted this assignment.'; break;
                        case 'overdue': echo 'This assignment is overdue and cannot be submitted.'; break;
                        case 'file_upload': echo 'File upload failed. Please try again.'; break;
                        case 'file_size': echo 'File size exceeds 10MB limit.'; break;
                        case 'file_move': echo 'Failed to save uploaded file.'; break;
                        case 'db': echo 'Database error occurred. Please try again.'; break;
                        default: echo 'An error occurred. Please try again.';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if ($existing_submission): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <strong>Already Submitted!</strong><br>
                    Submitted on: <?= date('M j, Y g:i A', strtotime($existing_submission['submitted_at'])) ?><br>
                    <?php if ($existing_submission['grade']): ?>
                        Grade: <?= htmlspecialchars($existing_submission['grade']) ?>/<?= $assignment['max_points'] ?><br>
                        <?php if ($existing_submission['feedback']): ?>
                            Feedback: <?= htmlspecialchars($existing_submission['feedback']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Status: Pending grading
                    <?php endif; ?>
                </div>
            <?php elseif ($is_overdue): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <strong>Assignment Overdue!</strong><br>
                    The deadline for this assignment has passed.
                </div>
            <?php else: ?>
                <form action="submit_process.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Upload File *</label>
                        <input type="file" name="assignment_file" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500"
                               accept=".pdf,.doc,.docx,.txt,.zip,.jpg,.png">
                        <p class="text-xs text-gray-500 mt-1">Accepted formats: PDF, DOC, DOCX, TXT, ZIP, JPG, PNG (Max: 10MB)</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Comment (Optional)</label>
                        <textarea name="comment" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500"
                                  placeholder="Any additional comments about your submission"></textarea>
                    </div>

                    <div class="flex gap-4">
                        <button type="submit" class="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700">
                            Submit Assignment
                        </button>
                        <a href="list.php?class_id=<?= $assignment['class_id'] ?>" 
                           class="flex-1 text-center bg-gray-300 text-gray-700 py-2 px-4 rounded-md hover:bg-gray-400">
                            Cancel
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
