<?php
session_start();
require_once '../config/database.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$class_id = $_GET['id'] ?? '';
if (empty($class_id)) {
    header('Location: ../dashboard/teacher.php');
    exit;
}

// Get class details, verify ownership
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: ../dashboard/teacher.php?error=not_found');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Class - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af'
                        }
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
</head>
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-blue-100 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 antialiased text-gray-900 dark:text-gray-100 selection:bg-blue-200 selection:text-blue-900">

<nav class="bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <div class="flex items-center gap-3">
                <svg class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253
                    m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="font-bold text-lg tracking-tight">EduClass</span>
                <span class="hidden sm:inline text-xs text-blue-100 ml-2">Instructor</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="../dashboard/teacher.php" class="hover:text-blue-100 text-sm">Dashboard</a>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-700 px-4 py-2 rounded-md text-white text-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="max-w-2xl mx-auto my-12 px-4 sm:px-6 lg:px-8">
    <section class="bg-white dark:bg-gray-800 shadow-lg rounded-xl p-8 ring-1 ring-blue-100 dark:ring-white/10">
        <div class="mb-8">
            <h2 class="text-2xl font-bold">Edit Class</h2>
            <p class="text-gray-500 dark:text-gray-300 mt-2">Update the details for your class below.</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-red-100 border border-red-200 p-4 dark:bg-red-900/20 dark:border-red-800/50">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-red-400 dark:text-red-200" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53-1.413-1.887a.75.75 0 00-1.214.882l1.616 2.268a.75.75 0 001.214 0l3.857-5.398z"
                        clip-rule="evenodd" />
                    </svg>
                    <span class="font-medium text-red-800 dark:text-red-200">
                        <?php
                        switch ($_GET['error']) {
                            case 'empty': echo 'Please fill in all required fields.'; break;
                            case 'dberror': echo 'Database error occurred. Please try again.'; break;
                            default: echo 'An error occurred. Please try again.';
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <form action="edit_process.php" method="POST" class="space-y-8" autocomplete="off">
            <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
            <div>
                <label for="class_name" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Class Name <span class="text-red-500">*</span>
                </label>
                <input id="class_name" name="class_name" type="text" required maxlength="100"
                       class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500"
                       value="<?= htmlspecialchars($class['name']) ?>"
                       aria-describedby="name-helper">
                <div id="name-helper" class="mt-1 text-xs text-gray-400">Full name for this class.</div>
            </div>

            <div>
                <label for="subject" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Subject <span class="text-red-500">*</span>
                </label>
                <input id="subject" name="subject" type="text" required maxlength="50"
                       class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500"
                       value="<?= htmlspecialchars($class['subject']) ?>"
                       aria-describedby="subject-helper">
                <div id="subject-helper" class="mt-1 text-xs text-gray-400">e.g., Mathematics, History</div>
            </div>

            <div>
                <label for="description" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Description
                </label>
                <textarea id="description" name="description" rows="4" maxlength="400"
                          class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500"><?= htmlspecialchars($class['description']) ?></textarea>
                <div class="mt-1 text-xs text-gray-400">Optional. Up to 400 characters.</div>
            </div>

            <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-800/20 p-5 rounded-xl">
                <label class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Class Code (Read-only)
                </label>
                <input type="text" value="<?= htmlspecialchars($class['code']) ?>" readonly
                       class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-gray-200 bg-gray-100 text-gray-500 dark:bg-gray-900 dark:text-blue-300 dark:ring-blue-700 cursor-not-allowed select-all">
                <div class="text-xs text-gray-500 mt-1">Share this code with students. It cannot be changed.</div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 mt-6">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 rounded-lg shadow transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Update Class
                </button>
                <a href="../dashboard/teacher.php"
                   class="flex-1 inline-block text-center bg-gray-200 hover:bg-gray-300 text-gray-700 py-3 rounded-lg shadow-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-200">
                    Cancel
                </a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
