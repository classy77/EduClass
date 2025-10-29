<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

// Get materials for this teacher's classes
$stmt = $pdo->prepare("
    SELECT m.*, c.name as class_name 
    FROM materials m 
    JOIN classes c ON m.class_id = c.id 
    WHERE c.teacher_id = ? 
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
    <title>My Materials - EduClass</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-lg">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h1 class="text-3xl font-bold text-blue-600">My Study Materials</h1>
                    <a href="upload.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                        Upload New Material
                    </a>
                </div>
            </div>
            
            <div class="p-6">
                <?php if (empty($materials)): ?>
                    <div class="text-center py-8">
                        <p class="text-gray-500 text-lg">No materials uploaded yet.</p>
                        <a href="upload.php" class="mt-4 inline-block bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                            Upload Your First Material
                        </a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-auto">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Class</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">File</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Uploaded</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($materials as $material): ?>
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($material['title']) ?></div>
                                            <?php if ($material['description']): ?>
                                                <div class="text-sm text-gray-500"><?= htmlspecialchars(substr($material['description'], 0, 100)) ?>...</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($material['class_name']) ?></td>
                                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($material['filename']) ?></td>
                                        <td class="px-6 py-4 text-sm text-gray-500"><?= date('M j, Y', strtotime($material['uploaded_at'])) ?></td>
                                        <td class="px-6 py-4 text-sm">
                                            <a href="download.php?id=<?= $material['id'] ?>" class="text-blue-600 hover:underline mr-3">Download</a>
                                            <a href="delete.php?id=<?= $material['id'] ?>" class="text-red-600 hover:underline" 
                                               onclick="return confirm('Are you sure you want to delete this material?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-6 text-center">
            <a href="../dashboard/teacher.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
