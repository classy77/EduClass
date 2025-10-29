<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$message = '';
$messageType = '';

// Get teacher's classes
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE teacher_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Materials - EduClass</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-blue-600 mb-6">Upload Study Materials</h1>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="mb-6 p-4 rounded-md bg-green-100 text-green-700">
                    Material uploaded successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="mb-6 p-4 rounded-md bg-red-100 text-red-700">
                    <?= htmlspecialchars($_GET['error']) ?>
                </div>
            <?php endif; ?>
            
            <form action="upload_process.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label for="class_id" class="block text-sm font-medium text-gray-700 mb-2">Select Class *</label>
                    <select name="class_id" id="class_id" required class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">Choose a class...</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Material Title *</label>
                    <input type="text" name="title" id="title" required maxlength="255" 
                           class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="description" rows="4" 
                              class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                
                <div>
                    <label for="material_file" class="block text-sm font-medium text-gray-700 mb-2">Upload File *</label>
                    <input type="file" name="material_file" id="material_file" required 
                           accept=".pdf,.doc,.docx,.txt,.ppt,.pptx,.jpg,.jpeg,.png"
                           class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    <p class="mt-2 text-sm text-gray-500">Allowed: PDF, DOC, DOCX, TXT, PPT, PPTX, JPG, PNG (Max: 50MB)</p>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 font-medium">
                    Upload Material
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <a href="list.php" class="text-blue-600 hover:underline mr-4">View Materials</a>
                <a href="../dashboard/teacher.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
