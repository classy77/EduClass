<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

// Get teacher's classes
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE teacher_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Announcement - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#2563eb',
                            600: '#1d4ed8',
                            700: '#1e40af'
                        }
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-blue-100 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 text-gray-900 dark:text-gray-100 antialiased">
<nav class="bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <div class="flex items-center gap-3">
                <svg class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253 m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="font-bold text-lg tracking-tight">EduClass</span>
                <span class="hidden sm:inline text-xs text-blue-100 ml-2">Instructor</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="list.php" class="hover:text-blue-100 text-sm">View Announcements</a>
                <a href="../dashboard/teacher.php" class="hover:text-blue-100 text-sm">Dashboard</a>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-700 px-4 py-2 rounded-md text-white text-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="max-w-xl mx-auto mt-12 px-4 sm:px-6 lg:px-8">
    <section class="bg-white dark:bg-gray-800 shadow-lg rounded-xl p-8 ring-1 ring-blue-100 dark:ring-white/10">
        <div class="mb-8">
            <h1 class="text-2xl font-bold flex items-center gap-3">
                <svg class="h-6 w-6 text-brand-600 dark:text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10V4a2 2 0 10-4 0v6H5.41a1 1 0 00-.71 1.71l6.29 6.29a1 1 0 001.42 0l6.29-6.29A1 1 0 0018.59 10H15z" /></svg>
                Create Announcement
            </h1>
            <p class="text-gray-500 dark:text-gray-300 mt-1">Share important information with your students</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-green-100 border border-green-200 p-4 flex items-center gap-2 dark:bg-green-900/20 dark:border-green-800/50">
                <svg class="h-5 w-5 text-green-400 dark:text-green-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" /></svg>
                <span class="font-medium text-green-800 dark:text-green-200">Announcement created successfully!</span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-red-100 border border-red-200 p-4 flex items-center gap-2 dark:bg-red-900/20 dark:border-red-800/50">
                <svg class="h-5 w-5 text-red-400 dark:text-red-200" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53-1.413-1.887a.75.75 0 00-1.214.882l1.616 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" /></svg>
                <span class="font-medium text-red-800 dark:text-red-200"><?= htmlspecialchars($_GET['error']) ?></span>
            </div>
        <?php endif; ?>

        <form action="create_process.php" method="POST" class="space-y-8" autocomplete="off">
            <div>
                <label for="class_id" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Select Class <span class="text-red-500">*</span>
                </label>
                <select name="class_id" id="class_id" required
                        class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500">
                    <option value="">Choose a class…</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="title" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Announcement Title <span class="text-red-500">*</span>
                </label>
                <input id="title" name="title" type="text" required maxlength="255"
                       placeholder="Enter announcement title"
                       class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500" />
            </div>

            <div>
                <label for="content" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Content <span class="text-red-500">*</span>
                </label>
                <textarea id="content" name="content" rows="8" required maxlength="2000"
                          placeholder="Write your announcement content here…"
                          class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500"></textarea>
                <div class="mt-1 text-xs text-gray-400">Max 2000 characters. Supports paragraphs.</div>
            </div>

            <div>
                <label for="priority" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Priority Level
                </label>
                <select name="priority" id="priority"
                        class="w-full px-4 py-3 rounded-lg border-0 shadow-sm ring-1 ring-inset ring-blue-200 dark:ring-blue-700 placeholder:text-gray-400 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 focus:ring-2 focus:ring-brand-500">
                    <option value="normal" selected>Normal</option>
                    <option value="important">Important</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 mt-8">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 rounded-lg shadow transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10V4a2 2 0 10-4 0v6H5.41a1 1 0 00-.71 1.71l6.29 6.29a1 1 0 001.42 0l6.29-6.29A1 1 0 0018.59 10H15z" />
                    </svg>
                    Create Announcement
                </button>
                <a href="list.php" class="flex-1 inline-block text-center bg-gray-200 hover:bg-gray-300 text-gray-700 py-3 rounded-lg shadow-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-200">
                    View Announcements
                </a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
