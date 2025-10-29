<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    // Fetch student's enrolled classes with teacher names and stats
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as teacher_name,
               COUNT(DISTINCT e2.student_id) as student_count,
               COUNT(DISTINCT a.id) as assignment_count
        FROM classes c 
        JOIN enrollments e ON c.id = e.class_id 
        JOIN users u ON c.teacher_id = u.id 
        LEFT JOIN enrollments e2 ON c.id = e2.class_id
        LEFT JOIN assignments a ON c.id = a.class_id
        WHERE e.student_id = ? 
        GROUP BY c.id, u.name
        ORDER BY e.joined_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch recent announcements from enrolled classes
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name, c.subject, u.name as teacher_name
        FROM announcements a 
        JOIN classes c ON a.class_id = c.id 
        JOIN users u ON c.teacher_id = u.id
        JOIN enrollments e ON c.id = e.class_id 
        WHERE e.student_id = ? 
        ORDER BY a.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch pending assignments with priority
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name, c.subject,
               s.id as submission_id,
               DATEDIFF(a.deadline, NOW()) as days_left
        FROM assignments a 
        JOIN classes c ON a.class_id = c.id 
        JOIN enrollments e ON c.id = e.class_id 
        LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
        WHERE e.student_id = ? 
        AND a.deadline > NOW() 
        AND s.id IS NULL
        ORDER BY a.deadline ASC
        LIMIT 8
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $pending_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get dashboard stats
    $stats = [
        'total_classes' => count($classes),
        'pending_assignments' => count($pending_assignments),
        'recent_announcements' => count($announcements)
    ];

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $classes = $announcements = $pending_assignments = [];
    $stats = ['total_classes' => 0, 'pending_assignments' => 0, 'recent_announcements' => 0];
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EduClass</title>
    <meta name="description" content="Access your courses, assignments, and announcements in your personalized student dashboard.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534'
                        }
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                        'bounce-soft': 'bounceSoft 2s ease-in-out infinite'
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
    
    <!-- Security meta tags -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com;">
</head>
<body class="min-h-full bg-gradient-to-br from-green-50 via-white to-blue-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">

    <!-- Skip link for accessibility -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-brand-600 focus:px-3 focus:py-2 focus:text-sm focus:text-white focus:outline-none focus:ring-2 focus:ring-white/50">
        Skip to main content
    </a>

    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg sticky top-0 z-40" role="navigation" aria-label="Main navigation">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <!-- Brand -->
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <div>
                        <h1 class="text-xl font-bold">EduClass</h1>
                        <span class="text-xs text-green-100">Student Portal</span>
                    </div>
                </div>

                <!-- User menu -->
                <div class="flex items-center gap-4">
                    <span class="hidden text-sm text-green-100 sm:block">
                        Welcome, <span class="font-semibold text-white"><?php echo htmlspecialchars($_SESSION['name'] ?? 'Student', ENT_QUOTES, 'UTF-8'); ?></span>
                    </span>
                    
                    <!-- Notifications (placeholder) -->
                    <button class="relative rounded-full p-2 text-green-100 hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="View notifications">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM10.001 3h4L12 0l-1.999 3zm-5 14c0-5.185 3.37-9.543 8-11.317C17.63 7.457 21 11.815 21 17H5.001z" />
                        </svg>
                        <?php if ($stats['pending_assignments'] > 0): ?>
                            <span class="absolute -top-1 -right-1 h-5 w-5 rounded-full bg-red-500 text-xs text-white flex items-center justify-center font-bold">
                                <?php echo min($stats['pending_assignments'], 9); ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <a href="../auth/logout_process.php" 
                       class="inline-flex items-center rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-green-600 transition-colors duration-200">
                        <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main id="main-content" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        
        <!-- Alert Messages -->
        <?php if (isset($_GET['joined'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-green-50 border border-green-200 p-4 dark:bg-green-900/20 dark:border-green-800/50">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-green-400 dark:text-green-300 mr-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" />
                    </svg>
                    <p class="font-medium text-green-800 dark:text-green-200">Successfully joined the class!</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-red-50 border border-red-200 p-4 dark:bg-red-900/20 dark:border-red-800/50">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-red-400 dark:text-red-300 mr-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                    </svg>
                    <p class="font-medium text-red-800 dark:text-red-200">
                        <?php 
                        echo ($_GET['error'] === 'notfound') 
                            ? 'Class not found. Please check the class code.' 
                            : 'An error occurred. Please try again.';
                        ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dashboard Stats -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/30">
                                <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Enrolled Classes</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['total_classes']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-orange-50 dark:bg-orange-900/30">
                                <svg class="h-6 w-6 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Pending Assignments</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['pending_assignments']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-green-50 dark:bg-green-900/30">
                                <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Recent Announcements</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['recent_announcements']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Join Class Section -->
        <div class="mb-8 overflow-hidden rounded-xl bg-gradient-to-r from-brand-500 to-brand-600 shadow-lg">
            <div class="p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                        </div>
                        <div class="text-white">
                            <h3 class="text-lg font-semibold">Join a New Class</h3>
                            <p class="text-sm text-green-100">Enter your class code to get started</p>
                        </div>
                    </div>
                </div>
                
                <form class="mt-4 flex flex-col gap-3 sm:flex-row" action="../classes/join_process.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" 
                           name="class_code" 
                           placeholder="Enter class code (e.g., ABC123)" 
                           required
                           maxlength="10"
                           pattern="[A-Za-z0-9]{6,10}"
                           class="flex-1 rounded-lg border-0 px-4 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-white/20 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-white sm:text-sm sm:leading-6"
                           aria-describedby="class-code-help">
                    <button type="submit" 
                            class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-2 text-sm font-semibold text-brand-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-brand-600 transition-colors duration-200">
                        <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Join Class
                    </button>
                </form>
                <p id="class-code-help" class="mt-2 text-xs text-green-100">Ask your teacher for the class code</p>
            </div>
        </div>

        <!-- Main Grid Layout -->
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            
            <!-- My Classes - Takes 2 columns on large screens -->
            <div class="lg:col-span-2">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Classes</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300">Your enrolled courses and class information</p>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($classes)): ?>
                            <div class="text-center py-12">
                                <div class="mx-auto h-24 w-24 text-gray-400 dark:text-gray-500">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                </div>
                                <h4 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">No classes joined yet</h4>
                                <p class="mt-2 text-gray-600 dark:text-gray-300">Get started by joining your first class with a class code from your teacher</p>
                                <button onclick="document.querySelector('input[name=class_code]').focus()" 
                                        class="mt-4 inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                    Join Your First Class
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="grid gap-4">
                                <?php foreach ($classes as $class): ?>
                                    <div class="rounded-lg border border-gray-200 p-4 transition-all duration-200 hover:shadow-md hover:border-gray-300 dark:border-gray-700 dark:hover:border-gray-600">
                                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-start gap-3">
                                                    <!-- Subject Icon -->
                                                    <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-purple-600 text-white text-sm font-bold">
                                                        <?php echo strtoupper(substr($class['subject'], 0, 2)); ?>
                                                    </div>
                                                    
                                                    <div class="flex-1 min-w-0">
                                                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white truncate">
                                                            <?php echo htmlspecialchars($class['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </h4>
                                                        <p class="text-sm text-gray-600 dark:text-gray-300">
                                                            <?php echo htmlspecialchars($class['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </p>
                                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                                            Instructor: <?php echo htmlspecialchars($class['teacher_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </p>
                                                        
                                                        <?php if (!empty($class['description'])): ?>
                                                            <p class="mt-2 text-sm text-gray-700 dark:text-gray-300 line-clamp-2">
                                                                <?php echo htmlspecialchars($class['description'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </p>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Class Stats -->
                                                        <div class="mt-3 flex flex-wrap gap-3 text-xs text-gray-500 dark:text-gray-400">
                                                            <span class="flex items-center gap-1">
                                                                <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                                    <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
                                                                </svg>
                                                                <?php echo $class['student_count']; ?> students
                                                            </span>
                                                            <span class="flex items-center gap-1">
                                                                <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                                    <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 110 2h-3a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H4a1 1 0 110-2V4zm3 1h2v2H7V5zm2 4H7v2h2V9zm2-4h2v2h-2V5zm2 4h-2v2h2V9z" clip-rule="evenodd" />
                                                                </svg>
                                                                <?php echo $class['assignment_count']; ?> assignments
                                                            </span>
                                                            <span class="font-mono font-bold text-brand-600 dark:text-brand-400">
                                                                Code: <?php echo htmlspecialchars($class['code'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <a href="../announcements/student_list.php?class_id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-blue-900/30 dark:text-blue-300 dark:hover:bg-blue-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd" />
                                                </svg>
                                                Announcements
                                            </a>
                                            
                                            <a href="../materials/student_list.php?class_id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-purple-50 px-3 py-1 text-xs font-medium text-purple-700 hover:bg-purple-100 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-purple-900/30 dark:text-purple-300 dark:hover:bg-purple-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2H4zm0 2h12v8H4V6z" clip-rule="evenodd" />
                                                </svg>
                                                Materials
                                            </a>
                                            
                                            <a href="../assignments/list.php?class_id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 hover:bg-orange-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-orange-900/30 dark:text-orange-300 dark:hover:bg-orange-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 110 2h-3a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H4a1 1 0 110-2V4z" clip-rule="evenodd" />
                                                </svg>
                                                Assignments
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar - Recent Announcements -->
            <div class="space-y-6">
                <!-- Recent Announcements -->
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Announcements</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($announcements)): ?>
                            <div class="text-center py-8">
                                <div class="text-gray-400 text-4xl mb-3">📢</div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">No announcements yet</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Check back later for updates</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($announcements as $announcement): ?>
                                    <div class="border-l-4 border-blue-500 pl-4 py-2">
                                        <h5 class="font-medium text-gray-900 text-sm dark:text-white line-clamp-2">
                                            <?php echo htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </h5>
                                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-1">
                                            <?php echo htmlspecialchars($announcement['class_name'], ENT_QUOTES, 'UTF-8'); ?> • 
                                            <?php echo htmlspecialchars($announcement['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                            by <?php echo htmlspecialchars($announcement['teacher_name'], ENT_QUOTES, 'UTF-8'); ?> • 
                                            <?php echo date('M j, Y', strtotime($announcement['created_at'])); ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="mt-4 text-center">
                                <a href="../announcements/student_list.php" 
                                   class="text-sm font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400 dark:hover:text-brand-300">
                                    View all announcements →
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Assignments Section -->
        <?php if (!empty($pending_assignments)): ?>
        <div class="mt-8 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
            <div class="border-b border-gray-200 bg-orange-50 px-6 py-4 dark:border-gray-700 dark:bg-orange-900/20">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-orange-600 dark:text-orange-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Pending Assignments</h3>
                    <span class="rounded-full bg-orange-100 px-2 py-1 text-xs font-medium text-orange-800 dark:bg-orange-900/50 dark:text-orange-200">
                        <?php echo count($pending_assignments); ?> due
                    </span>
                </div>
            </div>
            <div class="p-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    <?php foreach ($pending_assignments as $assignment): ?>
                        <?php 
                        $urgency_class = '';
                        $urgency_text = '';
                        if ($assignment['days_left'] <= 1) {
                            $urgency_class = 'bg-red-50 border-red-200 dark:bg-red-900/20 dark:border-red-800/50';
                            $urgency_text = 'text-red-700 dark:text-red-300';
                        } elseif ($assignment['days_left'] <= 3) {
                            $urgency_class = 'bg-yellow-50 border-yellow-200 dark:bg-yellow-900/20 dark:border-yellow-800/50';
                            $urgency_text = 'text-yellow-700 dark:text-yellow-300';
                        } else {
                            $urgency_class = 'bg-gray-50 border-gray-200 dark:bg-gray-700/50 dark:border-gray-600';
                            $urgency_text = 'text-gray-700 dark:text-gray-300';
                        }
                        ?>
                        <div class="rounded-lg border p-4 <?php echo $urgency_class; ?>">
                            <div class="flex items-start justify-between">
                                <div class="flex-1 min-w-0">
                                    <h5 class="font-semibold text-gray-900 dark:text-white truncate">
                                        <?php echo htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h5>
                                    <p class="text-sm text-gray-600 dark:text-gray-300 truncate">
                                        <?php echo htmlspecialchars($assignment['class_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p class="text-sm text-gray-700 dark:text-gray-300 mt-1 line-clamp-2">
                                        <?php echo htmlspecialchars($assignment['description'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    
                                    <div class="mt-2 flex items-center gap-2 text-xs <?php echo $urgency_text; ?>">
                                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                                        </svg>
                                        <span class="font-medium">
                                            Due: <?php echo date('M j, Y g:i A', strtotime($assignment['deadline'])); ?>
                                        </span>
                                        <?php if ($assignment['days_left'] >= 0): ?>
                                            <span>(<?php echo $assignment['days_left']; ?> day<?php echo $assignment['days_left'] != 1 ? 's' : ''; ?> left)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <a href="../assignments/submit.php?id=<?php echo $assignment['id']; ?>" 
                                   class="ml-4 inline-flex items-center rounded-md bg-brand-600 px-3 py-2 text-xs font-medium text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors duration-200 flex-shrink-0">
                                    Submit
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="mt-4 text-center">
                    <a href="../assignments/list.php" 
                       class="text-sm font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400 dark:hover:text-brand-300">
                        View all assignments →
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <script>
        // Enhance user experience with interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide success messages after 5 seconds
            const alerts = document.querySelectorAll('[role="alert"]');
            alerts.forEach(alert => {
                if (alert.classList.contains('bg-green-50') || alert.classList.contains('bg-green-900/20')) {
                    setTimeout(() => {
                        alert.style.transition = 'opacity 0.5s ease-out';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }, 5000);
                }
            });

            // Enhance class code input
            const classCodeInput = document.querySelector('input[name="class_code"]');
            if (classCodeInput) {
                classCodeInput.addEventListener('input', function(e) {
                    // Convert to uppercase and limit to alphanumeric
                    e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                });
                
                classCodeInput.addEventListener('paste', function(e) {
                    setTimeout(() => {
                        e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                    }, 0);
                });
            }

            // Add loading state to join class button
            const joinForm = document.querySelector('form[action="../classes/join_process.php"]');
            if (joinForm) {
                joinForm.addEventListener('submit', function() {
                    const button = this.querySelector('button[type="submit"]');
                    const originalText = button.innerHTML;
                    button.disabled = true;
                    button.innerHTML = '<svg class="animate-spin mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Joining...';
                    
                    // Restore button if form submission fails
                    setTimeout(() => {
                        button.disabled = false;
                        button.innerHTML = originalText;
                    }, 5000);
                });
            }
        });
    </script>
</body>
</html>
