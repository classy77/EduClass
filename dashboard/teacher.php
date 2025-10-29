<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in as teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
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
    // Fetch teacher's classes with detailed stats
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(DISTINCT e.student_id) as student_count,
               COUNT(DISTINCT a.id) as assignment_count,
               COUNT(DISTINCT m.id) as material_count,
               COUNT(DISTINCT an.id) as announcement_count
        FROM classes c 
        LEFT JOIN enrollments e ON c.id = e.class_id 
        LEFT JOIN assignments a ON c.id = a.class_id
        LEFT JOIN materials m ON c.id = m.class_id
        LEFT JOIN announcements an ON c.id = an.class_id
        WHERE c.teacher_id = ? 
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get dashboard analytics
    $analytics = [];
    
    // Total students across all classes
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT e.student_id) as total_students
        FROM classes c
        JOIN enrollments e ON c.id = e.class_id
        WHERE c.teacher_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $analytics['total_students'] = $stmt->fetchColumn() ?: 0;

    // Recent activity count (last 7 days)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as recent_submissions
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        JOIN classes c ON a.class_id = c.id
        WHERE c.teacher_id = ? AND s.submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $analytics['recent_submissions'] = $stmt->fetchColumn() ?: 0;

    // Pending grading
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as pending_grading
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        JOIN classes c ON a.class_id = c.id
        WHERE c.teacher_id = ? AND s.grade IS NULL
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $analytics['pending_grading'] = $stmt->fetchColumn() ?: 0;

    // Recent announcements
    $stmt = $pdo->prepare("
        SELECT an.*, c.name as class_name
        FROM announcements an
        JOIN classes c ON an.class_id = c.id
        WHERE c.teacher_id = ?
        ORDER BY an.created_at DESC
        LIMIT 3
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Upcoming assignment deadlines
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as class_name,
               COUNT(s.id) as submission_count,
               COUNT(DISTINCT e.student_id) as total_students
        FROM assignments a
        JOIN classes c ON a.class_id = c.id
        LEFT JOIN submissions s ON a.id = s.assignment_id
        LEFT JOIN enrollments e ON c.id = e.class_id
        WHERE c.teacher_id = ? AND a.deadline >= NOW()
        GROUP BY a.id
        ORDER BY a.deadline ASC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $upcoming_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $classes = $recent_announcements = $upcoming_assignments = [];
    $analytics = ['total_students' => 0, 'recent_submissions' => 0, 'pending_grading' => 0];
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - EduClass</title>
    <meta name="description" content="Manage your classes, assignments, and students from your comprehensive teacher dashboard.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af'
                        },
                        success: {
                            50: '#f0fdf4',
                            500: '#22c55e',
                            600: '#16a34a'
                        }
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                        'pulse-soft': 'pulseSoft 3s ease-in-out infinite'
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
    
    <!-- Security meta tags -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com;">
</head>
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-indigo-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">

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
                        <span class="text-xs text-blue-100">Instructor Portal</span>
                    </div>
                </div>

                <!-- Navigation Links (Hidden on mobile) -->
                <div class="hidden md:flex items-center gap-6">
                    <a href="../classes/manage.php" class="text-sm text-blue-100 hover:text-white transition-colors duration-200">
                        Manage Classes
                    </a>
                    <a href="../assignments/teacher_list.php" class="text-sm text-blue-100 hover:text-white transition-colors duration-200">
                        Assignments
                    </a>
                    <a href="../reports/dashboard.php" class="text-sm text-blue-100 hover:text-white transition-colors duration-200">
                        Reports
                    </a>
                </div>

                <!-- User menu -->
                <div class="flex items-center gap-4">
                    <span class="hidden text-sm text-blue-100 sm:block">
                        Welcome, <span class="font-semibold text-white"><?php echo htmlspecialchars($_SESSION['name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8'); ?></span>
                    </span>
                    
                    <!-- Notifications -->
                    <button class="relative rounded-full p-2 text-blue-100 hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="View notifications">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4.021 9.869A8.008 8.008 0 017.5 1.977M9.5 21c-1.035 0-1.875-.84-1.875-1.875V17.25c0-.621.504-1.125 1.125-1.125h1.5c.621 0 1.125.504 1.125 1.125v1.875c0 1.035-.84 1.875-1.875 1.875z" />
                        </svg>
                        <?php if ($analytics['pending_grading'] > 0): ?>
                            <span class="absolute -top-1 -right-1 h-5 w-5 rounded-full bg-red-500 text-xs text-white flex items-center justify-center font-bold">
                                <?php echo min($analytics['pending_grading'], 9); ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <a href="../auth/logout_process.php" 
                       class="inline-flex items-center rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-blue-600 transition-colors duration-200">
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
        
        <!-- Dashboard Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Teacher Dashboard
            </h2>
            <p class="mt-2 text-lg text-gray-600 dark:text-gray-300">
                Manage your classes, track student progress, and organize your teaching materials
            </p>
        </div>

        <!-- Success Messages -->
        <?php if (isset($_GET['created'])): ?>
            <div role="alert" class="mb-6 rounded-lg bg-success-50 border border-success-200 p-4 dark:bg-success-900/20 dark:border-success-800/50">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-success-400 dark:text-success-300 mr-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" />
                    </svg>
                    <p class="font-medium text-success-800 dark:text-success-200">Class created successfully!</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Analytics Dashboard -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Classes -->
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/30">
                                <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Classes</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo count($classes); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Students -->
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-green-50 dark:bg-green-900/30">
                                <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Students</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $analytics['total_students']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Submissions -->
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-purple-50 dark:bg-purple-900/30">
                                <svg class="h-6 w-6 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Recent Submissions</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $analytics['recent_submissions']; ?></p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">Last 7 days</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Grading -->
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-orange-50 dark:bg-orange-900/30">
                                <svg class="h-6 w-6 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">Pending Grading</h3>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $analytics['pending_grading']; ?></p>
                            <?php if ($analytics['pending_grading'] > 0): ?>
                                <p class="text-xs text-orange-600 dark:text-orange-400 font-medium">Needs attention</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="../classes/create.php" class="group relative overflow-hidden rounded-xl bg-gradient-to-r from-blue-500 to-blue-600 p-6 text-white shadow-lg hover:from-blue-600 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Create Class</h3>
                        <p class="text-sm text-blue-100">Start a new course</p>
                    </div>
                </div>
                <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
            </a>
            
            <a href="../assignments/create.php" class="group relative overflow-hidden rounded-xl bg-gradient-to-r from-green-500 to-green-600 p-6 text-white shadow-lg hover:from-green-600 hover:to-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-all duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Create Assignment</h3>
                        <p class="text-sm text-green-100">Add new task</p>
                    </div>
                </div>
                <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
            </a>
            
            <a href="../materials/upload.php" class="group relative overflow-hidden rounded-xl bg-gradient-to-r from-purple-500 to-purple-600 p-6 text-white shadow-lg hover:from-purple-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-all duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Upload Materials</h3>
                        <p class="text-sm text-purple-100">Share resources</p>
                    </div>
                </div>
                <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
            </a>
            
            <a href="../announcements/create.php" class="group relative overflow-hidden rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 p-6 text-white shadow-lg hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-all duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold">Post Announcement</h3>
                        <p class="text-sm text-orange-100">Notify students</p>
                    </div>
                </div>
                <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
            </a>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            
            <!-- My Classes - Takes 2 columns -->
            <div class="lg:col-span-2">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Classes</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-300">Manage and track your courses</p>
                            </div>
                            <a href="../classes/create.php" 
                               class="inline-flex items-center rounded-lg bg-brand-600 px-3 py-2 text-sm font-medium text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                New Class
                            </a>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($classes)): ?>
                            <div class="text-center py-12">
                                <div class="mx-auto h-24 w-24 text-gray-400 dark:text-gray-500">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                                <h4 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">No classes created yet</h4>
                                <p class="mt-2 text-gray-600 dark:text-gray-300">Get started by creating your first class and inviting students</p>
                                <a href="../classes/create.php" 
                                   class="mt-4 inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                    Create Your First Class
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="grid gap-6">
                                <?php foreach ($classes as $class): ?>
                                    <div class="rounded-lg border border-gray-200 p-6 transition-all duration-200 hover:shadow-md hover:border-gray-300 dark:border-gray-700 dark:hover:border-gray-600">
                                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-start gap-4">
                                                    <!-- Subject Badge -->
                                                    <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white text-sm font-bold">
                                                        <?php echo strtoupper(substr($class['subject'], 0, 2)); ?>
                                                    </div>
                                                    
                                                    <div class="flex-1 min-w-0">
                                                        <h4 class="text-xl font-semibold text-gray-900 dark:text-white">
                                                            <?php echo htmlspecialchars($class['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </h4>
                                                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                                            <?php echo htmlspecialchars($class['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </p>
                                                        
                                                        <?php if (!empty($class['description'])): ?>
                                                            <p class="mt-2 text-sm text-gray-700 dark:text-gray-300 line-clamp-2">
                                                                <?php echo htmlspecialchars($class['description'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </p>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Class Stats -->
                                                        <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                                                            <div class="text-center">
                                                                <p class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $class['student_count']; ?></p>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400">Students</p>
                                                            </div>
                                                            <div class="text-center">
                                                                <p class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $class['assignment_count']; ?></p>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400">Assignments</p>
                                                            </div>
                                                            <div class="text-center">
                                                                <p class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $class['material_count']; ?></p>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400">Materials</p>
                                                            </div>
                                                            <div class="text-center">
                                                                <p class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $class['announcement_count']; ?></p>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400">Announcements</p>
                                                            </div>
                                                        </div>
                                                        
                                                        <!-- Class Code -->
                                                        <div class="mt-4 inline-flex items-center gap-2 rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-700/50">
                                                            <span class="text-xs text-gray-500 dark:text-gray-400">Class Code:</span>
                                                            <span class="font-mono text-sm font-bold text-brand-600 dark:text-brand-400">
                                                                <?php echo htmlspecialchars($class['code'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </span>
                                                            <button onclick="copyToClipboard('<?php echo htmlspecialchars($class['code'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                                    class="ml-2 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                                                    aria-label="Copy class code">
                                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                                </svg>
                                                            </button>
                                                        </div>
                                                        
                                                        <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                            Created: <?php echo date('M j, Y', strtotime($class['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div class="mt-6 flex flex-wrap gap-2">
                                            <a href="../classes/edit.php?id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-yellow-50 px-3 py-2 text-xs font-medium text-yellow-700 hover:bg-yellow-100 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:hover:bg-yellow-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Edit Class
                                            </a>
                                            
                                            <a href="../classes/students.php?id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-green-50 px-3 py-2 text-xs font-medium text-green-700 hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-green-900/30 dark:text-green-300 dark:hover:bg-green-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                                </svg>
                                                Manage Students
                                            </a>
                                            
                                            <a href="../assignments/list.php?class_id=<?php echo $class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-purple-50 px-3 py-2 text-xs font-medium text-purple-700 hover:bg-purple-100 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-purple-900/30 dark:text-purple-300 dark:hover:bg-purple-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                Assignments
                                            </a>
                                            
                                            <button onclick="confirmDelete(<?php echo $class['id']; ?>)"
                                                    class="inline-flex items-center rounded-md bg-red-50 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors duration-200 dark:bg-red-900/30 dark:text-red-300 dark:hover:bg-red-900/50">
                                                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar Content -->
            <div class="space-y-6">
                
                <!-- Recent Announcements -->
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Announcements</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($recent_announcements)): ?>
                            <div class="text-center py-6">
                                <div class="text-gray-400 text-3xl mb-2">📢</div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">No announcements yet</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_announcements as $announcement): ?>
                                    <div class="border-l-4 border-orange-500 pl-4">
                                        <h5 class="font-medium text-gray-900 text-sm dark:text-white">
                                            <?php echo htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </h5>
                                        <p class="text-xs text-gray-600 dark:text-gray-300">
                                            <?php echo htmlspecialchars($announcement['class_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                        <p class="text-xs text-gray-400 dark:text-gray-500">
                                            <?php echo date('M j, Y', strtotime($announcement['created_at'])); ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Assignment Deadlines -->
                <?php if (!empty($upcoming_assignments)): ?>
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Upcoming Deadlines</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php foreach ($upcoming_assignments as $assignment): ?>
                                <div class="border-l-4 border-blue-500 pl-4">
                                    <h5 class="font-medium text-gray-900 text-sm dark:text-white">
                                        <?php echo htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h5>
                                    <p class="text-xs text-gray-600 dark:text-gray-300">
                                        <?php echo htmlspecialchars($assignment['class_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Due: <?php echo date('M j, Y g:i A', strtotime($assignment['deadline'])); ?>
                                    </p>
                                    <p class="text-xs text-blue-600 dark:text-blue-400">
                                        <?php echo $assignment['submission_count']; ?>/<?php echo $assignment['total_students']; ?> submitted
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Enhanced dashboard functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide success messages
            const alerts = document.querySelectorAll('[role="alert"]');
            alerts.forEach(alert => {
                if (alert.classList.contains('bg-success-50') || alert.classList.contains('bg-success-900/20')) {
                    setTimeout(() => {
                        alert.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                        alert.style.opacity = '0';
                        alert.style.transform = 'translateY(-10px)';
                        setTimeout(() => alert.remove(), 500);
                    }, 5000);
                }
            });
        });

        // Copy class code to clipboard
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                // Show temporary success message
                const toast = document.createElement('div');
                toast.className = 'fixed top-4 right-4 z-50 rounded-lg bg-green-600 px-4 py-2 text-sm text-white shadow-lg';
                toast.textContent = 'Class code copied!';
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.transition = 'opacity 0.3s ease-out';
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 300);
                }, 2000);
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                alert('Class code copied: ' + text);
            });
        }

        // Confirm delete with modern dialog
        function confirmDelete(classId) {
            if (confirm('Are you sure you want to delete this class? This action cannot be undone and will remove all associated assignments, materials, and student enrollments.')) {
                window.location.href = `../classes/delete.php?id=${classId}`;
            }
        }
    </script>
</body>
</html>
