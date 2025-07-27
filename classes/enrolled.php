<?php
session_start();
require_once '../config/database.php';
// Ensure the user is logged in as a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}
// Get classes this student is enrolled in
$stmt = $pdo->prepare("
    SELECT c.* FROM classes c
    JOIN enrollments e ON c.id = e.class_id
    WHERE e.student_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Classes - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
<div class="max-w-4xl mx-auto py-10">
    <h2 class="text-2xl font-bold mb-4">My Enrolled Classes</h2>
    <div class="grid md:grid-cols-2 gap-6">
        <?php foreach ($classes as $class): ?>
        <div class="bg-white rounded shadow p-5">
            <h3 class="text-xl font-semibold"><?= htmlspecialchars($class['name']) ?></h3>
            <div class="text-gray-600 mb-2"><?= htmlspecialchars($class['subject']) ?></div>
            <div class="text-sm text-gray-500 mb-3"><?= htmlspecialchars($class['description']) ?></div>
            <div class="text-sm">
                <span class="font-semibold">Class Code:</span> <?= htmlspecialchars($class['code']) ?>
            </div>
            <div class="mt-4">
                <a href="../announcements/list.php?class_id=<?= $class['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">View Announcements</a>
                <a href="../materials/list.php?class_id=<?= $class['id'] ?>" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Study Materials</a>
                <a href="../assignments/list.php?class_id=<?= $class['id'] ?>" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">Assignments</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($classes)): ?>
            <div>You have not joined any classes yet. <a href="join.php" class="text-blue-600">Join a class</a>.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
