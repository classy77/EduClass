<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit;
}
$stmt = $pdo->prepare("
    SELECT a.*, c.name as class_name 
    FROM announcements a 
    JOIN classes c ON a.class_id = c.id 
    WHERE c.teacher_id = ? 
    ORDER BY a.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$announcements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Announcements - EduClass</title>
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
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-blue-100 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 antialiased text-gray-900 dark:text-gray-100">

<nav class="bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <div class="flex items-center gap-3">
                <svg class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253
                    m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="font-bold text-lg tracking-tight">EduClass</span>
                <span class="hidden sm:inline text-xs text-blue-100 ml-2">Instructor</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="../dashboard/teacher.php" class="hover:text-blue-100 text-sm">Dashboard</a>
                <a href="create.php" class="inline-flex bg-white/20 hover:bg-white/30 rounded px-3 py-2 items-center gap-2 text-sm font-semibold">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    Create Announcement
                </a>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-700 px-4 py-2 rounded-md text-white text-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="max-w-5xl mx-auto my-12 px-4 sm:px-6 lg:px-8">
    <section>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold flex items-center gap-3">
                    <svg class="h-6 w-6 text-brand-600 dark:text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10V4a2 2 0 10-4 0v6H5.41a1 1 0 00-.71 1.71l6.29 6.29a1 1 0 001.42 0l6.29-6.29A1 1 0 0018.59 10H15z" />
                    </svg>
                    My Announcements
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-300 mt-1">Manage all your class announcements</p>
            </div>
            <a href="create.php" class="inline-flex mt-4 md:mt-0 gap-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium px-4 py-2 rounded-lg shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                New Announcement
            </a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-green-100 border border-green-200 p-4 flex items-center gap-2 dark:bg-green-900/20 dark:border-green-800/50">
                <svg class="h-5 w-5 text-green-400 dark:text-green-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" /></svg>
                <span class="font-medium text-green-800 dark:text-green-200">Announcement deleted successfully!</span>
            </div>
        <?php endif; ?>

        <!-- Announcement Content -->
        <?php if (empty($announcements)): ?>
            <div class="flex flex-col items-center justify-center py-16">
                <div class="text-6xl mb-4 text-blue-300 dark:text-blue-700">📣</div>
                <h3 class="text-xl font-semibold mb-2 text-gray-800 dark:text-white">No announcements created yet</h3>
                <p class="text-gray-500 dark:text-gray-300 mb-8">Start communicating with your students</p>
                <a href="create.php" class="inline-flex gap-2 bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-lg shadow font-medium">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    Create Your First Announcement
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-7 announcements-grid">
                <?php foreach ($announcements as $announcement): ?>
                    <div class="rounded-xl bg-white shadow-lg ring-1 ring-blue-100 p-5 flex flex-col justify-between dark:bg-gray-800 dark:ring-white/10 announcement-card">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-lg font-bold truncate"><?= htmlspecialchars($announcement['title']) ?></h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    <?php
                                        switch ($announcement['priority']) {
                                            case 'urgent':    echo 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';    break;
                                            case 'important': echo 'bg-yellow-100 text-yellow-900 dark:bg-yellow-900/30 dark:text-yellow-300'; break;
                                            default:          echo 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                                        }
                                    ?>">
                                    <?= ucfirst($announcement['priority']) ?>
                                </span>
                            </div>
                            <div class="flex gap-2 items-center mb-4">
                                <span class="bg-blue-50 text-blue-600 py-1 px-3 rounded-full text-xs font-medium dark:bg-blue-900/40 dark:text-blue-200">
                                    <svg class="inline h-4 w-4 mr-1 align-text-bottom" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <?= htmlspecialchars($announcement['class_name']) ?>
                                </span>
                            </div>
                            <p class="text-gray-700 dark:text-gray-300 mb-6 text-sm line-clamp-3 min-h-[3em]"><?= nl2br(htmlspecialchars(mb_strimwidth($announcement['content'],0,150,'…'))) ?></p>
                        </div>
                        <div class="flex items-center justify-between text-xs text-gray-400 dark:text-gray-500 mt-auto pt-3">
                            <div>
                                <svg class="inline h-4 w-4 mr-1 align-text-bottom" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <?= date('M j, Y g:i A', strtotime($announcement['created_at'])) ?>
                            </div>
                            <div class="flex gap-2">
                                <a href="view.php?id=<?= $announcement['id'] ?>" class="inline-flex items-center gap-1 px-3 py-1 rounded text-blue-700 bg-blue-100 hover:bg-blue-200 text-xs font-medium dark:bg-blue-900/30 dark:text-blue-200 dark:hover:bg-blue-900/50">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M10 4a6 6 0 100 12A6 6 0 0010 4zM2 10a8 8 0 1116 0A8 8 0 012 10z" /></svg>
                                    View
                                </a>
                                <a href="edit.php?id=<?= $announcement['id'] ?>" class="inline-flex items-center gap-1 px-3 py-1 rounded text-yellow-800 bg-yellow-100 hover:bg-yellow-200 text-xs font-medium dark:bg-yellow-900/30 dark:text-yellow-200 dark:hover:bg-yellow-900/50">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M17.414 2.586A2 2 0 0120 4.586l-9.293 9.293a1 1 0 01-.293.293l-5 2a1 1 0 01-1.27-1.27l2-5a1 1 0 01.293-.293L15.414 2.586a2 2 0 012 0z" /></svg>
                                    Edit
                                </a>
                                <a href="delete.php?id=<?= $announcement['id'] ?>" 
                                   class="inline-flex items-center gap-1 px-3 py-1 rounded text-red-700 bg-red-100 hover:bg-red-200 text-xs font-medium dark:bg-red-900/30 dark:text-red-200 dark:hover:bg-red-900/50"
                                   onclick="return confirm('Are you sure you want to delete this announcement?')">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M6 6a1 1 0 000 2h8a1 1 0 000-2H6zM4 6v2a2 2 0 002 2v8a2 2 0 002 2h4a2 2 0 002-2v-8a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2z" /></svg>
                                    Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Bottom navigation -->
        <div class="flex gap-4 pt-10 justify-end mt-8">
            <a href="create.php" class="inline-flex bg-brand-600 hover:bg-brand-700 text-white px-5 py-2 rounded-lg font-medium items-center gap-2">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                Create Announcement
            </a>
            <a href="../dashboard/teacher.php" class="inline-flex bg-gray-200 hover:bg-gray-300 text-gray-700 px-5 py-2 rounded-lg font-medium items-center gap-2 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-900">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7m-7-7v18"/></svg>
                Dashboard
            </a>
        </div>
    </section>
</main>
</body>
</html>
