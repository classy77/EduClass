<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Class - EduClass</title>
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

    <div class="max-w-lg mx-auto py-12 px-4">
        <div class="bg-white shadow-md rounded-lg p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Join a Class</h2>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <?php 
                    switch($_GET['error']) {
                        case 'notfound': echo 'Class not found. Please check the class code.'; break;
                        case 'already_enrolled': echo 'You are already enrolled in this class.'; break;
                        case 'dberror': echo 'Database error occurred. Please try again.'; break;
                        default: echo 'An error occurred. Please try again.';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <form action="join_process.php" method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Class Code *</label>
                    <input type="text" name="class_code" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" 
                           placeholder="Enter the class code (e.g., A1B2C3D4)"
                           style="text-transform: uppercase;"
                           maxlength="8">
                    <p class="text-xs text-gray-500 mt-1">Ask your teacher for the class code</p>
                </div>

                <div class="flex gap-4">
                    <button type="submit" 
                            class="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                        Join Class
                    </button>
                    <a href="../dashboard/student.php" 
                       class="flex-1 text-center bg-gray-300 text-gray-700 py-2 px-4 rounded-md hover:bg-gray-400">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
