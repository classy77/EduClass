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
    // Fetch teacher's classes with comprehensive stats
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(DISTINCT e.student_id) as student_count,
               COUNT(DISTINCT a.id) as assignment_count,
               COUNT(DISTINCT m.id) as material_count,
               COUNT(DISTINCT an.id) as announcement_count,
               COUNT(DISTINCT CASE WHEN s.grade IS NULL AND a.deadline > NOW() THEN s.id END) as pending_submissions,
               AVG(CASE WHEN s.grade IS NOT NULL THEN s.grade END) as avg_grade
        FROM classes c 
        LEFT JOIN enrollments e ON c.id = e.class_id 
        LEFT JOIN assignments a ON c.id = a.class_id
        LEFT JOIN materials m ON c.id = m.class_id
        LEFT JOIN announcements an ON c.id = an.class_id
        LEFT JOIN submissions s ON a.id = s.assignment_id
        WHERE c.teacher_id = ? 
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get selected class details if class_id is provided
    $selected_class = null;
    $class_students = [];
    $class_assignments = [];
    $class_analytics = [];
    
    if (isset($_GET['class_id'])) {
        $class_id = $_GET['class_id'];
        
        // Fetch class details
        $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$class_id, $_SESSION['user_id']]);
        $selected_class = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($selected_class) {
            // Fetch enrolled students with detailed info
            $stmt = $pdo->prepare("
                SELECT u.*, e.joined_at,
                       COUNT(DISTINCT s.id) as total_submissions,
                       COUNT(DISTINCT CASE WHEN s.grade IS NOT NULL THEN s.id END) as graded_submissions,
                       AVG(CASE WHEN s.grade IS NOT NULL THEN s.grade END) as avg_grade,
                       MAX(s.submitted_at) as last_submission
                FROM users u
                JOIN enrollments e ON u.id = e.student_id
                LEFT JOIN submissions s ON u.id = s.student_id
                LEFT JOIN assignments a ON s.assignment_id = a.id AND a.class_id = ?
                WHERE e.class_id = ? AND u.role = 'student'
                GROUP BY u.id, e.joined_at
                ORDER BY u.name ASC
            ");
            $stmt->execute([$class_id, $class_id]);
            $class_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fetch class assignments with submission stats
            $stmt = $pdo->prepare("
                SELECT a.*, 
                       COUNT(DISTINCT s.id) as total_submissions,
                       COUNT(DISTINCT e.student_id) as total_students,
                       COUNT(DISTINCT CASE WHEN s.grade IS NOT NULL THEN s.id END) as graded_submissions
                FROM assignments a
                LEFT JOIN submissions s ON a.id = s.assignment_id
                LEFT JOIN enrollments e ON a.class_id = e.class_id
                WHERE a.class_id = ?
                GROUP BY a.id
                ORDER BY a.created_at DESC
            ");
            $stmt->execute([$class_id]);
            $class_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate class analytics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(DISTINCT e.student_id) as total_students,
                    COUNT(DISTINCT a.id) as total_assignments,
                    COUNT(DISTINCT s.id) as total_submissions,
                    AVG(CASE WHEN s.grade IS NOT NULL THEN s.grade END) as class_average,
                    COUNT(DISTINCT CASE WHEN s.grade IS NULL AND a.deadline < NOW() THEN s.assignment_id END) as overdue_assignments
                FROM enrollments e
                LEFT JOIN assignments a ON e.class_id = a.class_id
                LEFT JOIN submissions s ON a.id = s.assignment_id AND e.student_id = s.student_id
                WHERE e.class_id = ?
            ");
            $stmt->execute([$class_id]);
            $class_analytics = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $classes = $class_students = $class_assignments = [];
    $class_analytics = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes - EduClass</title>
    <meta name="description" content="Comprehensive class management interface for teachers to manage students, assignments, and analytics.">
    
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
                        'slide-in': 'slideIn 0.3s ease-out'
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
    
    <!-- Chart.js for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="min-h-full bg-gradient-to-br from-blue-50 via-white to-indigo-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">

    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-lg sticky top-0 z-40">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="../teacher/dashboard.php" class="flex items-center gap-2 hover:text-blue-100 transition-colors duration-200">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back to Dashboard
                    </a>
                </div>
                
                <div class="flex items-center gap-4">
                    <h1 class="text-xl font-bold">Class Management</h1>
                </div>
                
                <div class="flex items-center gap-4">
                    <span class="text-sm text-blue-100">
                        <?php echo htmlspecialchars($_SESSION['name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <a href="../auth/logout_process.php" 
                       class="inline-flex items-center rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700 transition-colors duration-200">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Class Management Center
            </h2>
            <p class="mt-2 text-lg text-gray-600 dark:text-gray-300">
                Comprehensive tools to manage your classes, students, and academic progress
            </p>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
            
            <!-- Class List Sidebar -->
            <div class="lg:col-span-1">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10 sticky top-24">
                    <div class="border-b border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-700/50">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Classes</h3>
                            <a href="create.php" 
                               class="inline-flex items-center rounded-md bg-brand-600 px-2 py-1 text-xs font-medium text-white hover:bg-brand-700 transition-colors duration-200">
                                <svg class="mr-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                New
                            </a>
                        </div>
                    </div>
                    
                    <div class="p-4">
                        <?php if (empty($classes)): ?>
                            <div class="text-center py-8">
                                <div class="text-gray-400 text-3xl mb-2">📚</div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">No classes yet</p>
                                <a href="create.php" 
                                   class="mt-2 inline-flex items-center text-sm text-brand-600 hover:text-brand-500 dark:text-brand-400">
                                    Create your first class
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="space-y-2">
                                <?php foreach ($classes as $class): ?>
                                    <a href="?class_id=<?php echo $class['id']; ?>" 
                                       class="block p-3 rounded-lg border transition-all duration-200 hover:shadow-md <?php echo (isset($_GET['class_id']) && $_GET['class_id'] == $class['id']) ? 'bg-brand-50 border-brand-200 dark:bg-brand-900/20 dark:border-brand-800/50' : 'bg-white border-gray-200 hover:border-gray-300 dark:bg-gray-700/50 dark:border-gray-600 dark:hover:border-gray-500'; ?>">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white text-xs font-bold">
                                                <?php echo strtoupper(substr($class['subject'], 0, 2)); ?>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="font-medium text-gray-900 dark:text-white truncate">
                                                    <?php echo htmlspecialchars($class['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </h4>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                                    <?php echo htmlspecialchars($class['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                                </p>
                                                <div class="flex items-center gap-2 mt-1">
                                                    <span class="text-xs text-gray-400 dark:text-gray-500">
                                                        <?php echo $class['student_count']; ?> students
                                                    </span>
                                                    <span class="text-xs text-gray-300 dark:text-gray-600">•</span>
                                                    <span class="text-xs text-gray-400 dark:text-gray-500">
                                                        <?php echo $class['assignment_count']; ?> assignments
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="lg:col-span-3">
                <?php if (!$selected_class): ?>
                    <!-- Welcome Screen -->
                    <div class="text-center py-16">
                        <div class="mx-auto h-32 w-32 text-gray-400 dark:text-gray-500 mb-6">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
                            Select a Class to Manage
                        </h3>
                        <p class="text-lg text-gray-600 dark:text-gray-300 mb-8 max-w-2xl mx-auto">
                            Choose a class from the sidebar to view detailed student rosters, manage assignments, 
                            track progress, and access comprehensive analytics for your course.
                        </p>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="h-10 w-10 rounded-lg bg-blue-50 flex items-center justify-center dark:bg-blue-900/30">
                                        <svg class="h-5 w-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">Student Management</h4>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300">
                                    View enrolled students, track their progress, manage attendance, and monitor individual performance metrics.
                                </p>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="h-10 w-10 rounded-lg bg-green-50 flex items-center justify-center dark:bg-green-900/30">
                                        <svg class="h-5 w-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">Analytics & Reports</h4>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300">
                                    Access detailed analytics, performance trends, assignment statistics, and comprehensive progress reports.
                                </p>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="h-10 w-10 rounded-lg bg-purple-50 flex items-center justify-center dark:bg-purple-900/30">
                                        <svg class="h-5 w-5 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">Assignment Tracking</h4>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300">
                                    Monitor assignment submissions, track grading progress, and manage deadlines efficiently.
                                </p>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="h-10 w-10 rounded-lg bg-orange-50 flex items-center justify-center dark:bg-orange-900/30">
                                        <svg class="h-5 w-5 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">Class Settings</h4>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300">
                                    Customize class settings, manage enrollment, update course information, and configure preferences.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- Class Management Interface -->
                    <div class="space-y-8">
                        
                        <!-- Class Header -->
                        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-xl shadow-lg text-white p-6">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                <div class="flex items-center gap-4 mb-4 md:mb-0">
                                    <div class="flex h-16 w-16 items-center justify-center rounded-lg bg-white/20 backdrop-blur-sm">
                                        <span class="text-2xl font-bold">
                                            <?php echo strtoupper(substr($selected_class['subject'], 0, 2)); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h3 class="text-2xl font-bold">
                                            <?php echo htmlspecialchars($selected_class['name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </h3>
                                        <p class="text-lg text-indigo-100">
                                            <?php echo htmlspecialchars($selected_class['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                        <p class="text-sm text-indigo-200 mt-1">
                                            Class Code: <span class="font-mono font-bold"><?php echo htmlspecialchars($selected_class['code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="flex flex-wrap gap-2">
                                    <a href="edit.php?id=<?php echo $selected_class['id']; ?>" 
                                       class="inline-flex items-center rounded-lg bg-white/20 px-4 py-2 text-sm font-medium text-white hover:bg-white/30 transition-colors duration-200">
                                        <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        Edit Class
                                    </a>
                                    <a href="../assignments/create.php?class_id=<?php echo $selected_class['id']; ?>" 
                                       class="inline-flex items-center rounded-lg bg-white/20 px-4 py-2 text-sm font-medium text-white hover:bg-white/30 transition-colors duration-200">
                                        <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                        </svg>
                                        New Assignment
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Analytics Dashboard -->
                        <?php if (!empty($class_analytics)): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/30">
                                            <svg class="h-5 w-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Students</h4>
                                        <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $class_analytics['total_students'] ?: 0; ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-50 dark:bg-green-900/30">
                                            <svg class="h-5 w-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Assignments</h4>
                                        <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $class_analytics['total_assignments'] ?: 0; ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-50 dark:bg-purple-900/30">
                                            <svg class="h-5 w-5 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Submissions</h4>
                                        <p class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $class_analytics['total_submissions'] ?: 0; ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 dark:bg-gray-800 dark:ring-white/10">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-50 dark:bg-orange-900/30">
                                            <svg class="h-5 w-5 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Class Average</h4>
                                        <p class="text-2xl font-bold text-gray-900 dark:text-white">
                                            <?php echo $class_analytics['class_average'] ? number_format($class_analytics['class_average'], 1) . '%' : 'N/A'; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Tabbed Interface -->
                        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-white/10">
                            <!-- Tab Navigation -->
                            <div class="border-b border-gray-200 dark:border-gray-700">
                                <nav class="flex space-x-8 px-6" aria-label="Tabs">
                                    <button onclick="switchTab('students')" 
                                            id="tab-students"
                                            class="tab-button border-b-2 py-4 px-1 text-sm font-medium transition-colors duration-200 border-brand-500 text-brand-600 dark:text-brand-400">
                                        <svg class="mr-2 h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                        </svg>
                                        Students (<?php echo count($class_students); ?>)
                                    </button>
                                    <button onclick="switchTab('assignments')" 
                                            id="tab-assignments"
                                            class="tab-button border-b-2 py-4 px-1 text-sm font-medium transition-colors duration-200 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300">
                                        <svg class="mr-2 h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Assignments (<?php echo count($class_assignments); ?>)
                                    </button>
                                    <button onclick="switchTab('analytics')" 
                                            id="tab-analytics"
                                            class="tab-button border-b-2 py-4 px-1 text-sm font-medium transition-colors duration-200 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300">
                                        <svg class="mr-2 h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                        Analytics
                                    </button>
                                </nav>
                            </div>

                            <!-- Tab Content -->
                            <div class="p-6">
                                
                                <!-- Students Tab -->
                                <div id="content-students" class="tab-content">
                                    <div class="flex items-center justify-between mb-6">
                                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white">Enrolled Students</h4>
                                        <div class="flex gap-2">
                                            <!-- <button onclick="exportStudentRoster()" 
                                                    class="inline-flex items-center rounded-md bg-gray-50 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                                                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                Export
                                            </button> -->
                                            <button onclick="bulkAction()" 
                                                    class="inline-flex items-center rounded-md bg-brand-600 px-3 py-2 text-sm font-medium text-white hover:bg-brand-700">
                                                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                                </svg>
                                                Add Students
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <?php if (empty($class_students)): ?>
                                        <div class="text-center py-12">
                                            <div class="text-gray-400 text-5xl mb-4">👥</div>
                                            <h5 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No students enrolled yet</h5>
                                            <p class="text-gray-600 dark:text-gray-300 mb-4">Share the class code with students so they can join</p>
                                            <div class="inline-flex items-center gap-2 rounded-lg bg-gray-50 px-4 py-3 dark:bg-gray-700/50">
                                                <span class="text-sm text-gray-500 dark:text-gray-400">Class Code:</span>
                                                <span class="font-mono text-lg font-bold text-brand-600 dark:text-brand-400">
                                                    <?php echo htmlspecialchars($selected_class['code'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                                <button onclick="copyToClipboard('<?php echo htmlspecialchars($selected_class['code'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                        class="ml-2 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                                <thead class="bg-gray-50 dark:bg-gray-700">
                                                    <tr>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                                            <input type="checkbox" id="select-all" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                                        </th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Student</th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Performance</th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Progress</th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Joined</th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                                                    <?php foreach ($class_students as $student): ?>
                                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" 
                                                                       class="student-checkbox rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <div class="flex items-center">
                                                                    <div class="h-10 w-10 flex-shrink-0">
                                                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-purple-400 to-pink-400 flex items-center justify-center text-white font-semibold">
                                                                            <?php echo strtoupper(substr($student['name'], 0, 2)); ?>
                                                                        </div>
                                                                    </div>
                                                                    <div class="ml-4">
                                                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                                                            <?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                                        </div>
                                                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                                                            <?php echo htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <div class="text-sm text-gray-900 dark:text-white">
                                                                    <?php if ($student['avg_grade']): ?>
                                                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium <?php 
                                                                            if ($student['avg_grade'] >= 90) echo 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
                                                                            elseif ($student['avg_grade'] >= 80) echo 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
                                                                            elseif ($student['avg_grade'] >= 70) echo 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300';
                                                                            else echo 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
                                                                        ?>">
                                                                            <?php echo number_format($student['avg_grade'], 1); ?>%
                                                                        </span>
                                                                    <?php else: ?>
                                                                        <span class="text-gray-400 dark:text-gray-500">No grades</span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <div class="text-sm text-gray-900 dark:text-white">
                                                                    <?php echo $student['graded_submissions']; ?>/<?php echo $student['total_submissions']; ?> completed
                                                                </div>
                                                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1 dark:bg-gray-700">
                                                                    <div class="bg-brand-600 h-2 rounded-full" style="width: <?php echo $student['total_submissions'] > 0 ? ($student['graded_submissions'] / $student['total_submissions'] * 100) : 0; ?>%"></div>
                                                                </div>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                                                <?php echo date('M j, Y', strtotime($student['joined_at'])); ?>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                                <div class="flex gap-2">
                                                                    <button onclick="viewStudentProfile(<?php echo $student['id']; ?>)" 
                                                                            class="text-brand-600 hover:text-brand-900 dark:text-brand-400 dark:hover:text-brand-300">
                                                                        View
                                                                    </button>
                                                                    <button onclick="removeStudent(<?php echo $student['id']; ?>)" 
                                                                            class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300">
                                                                        Remove
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Assignments Tab -->
                                <div id="content-assignments" class="tab-content hidden">
                                    <div class="flex items-center justify-between mb-6">
                                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white">Class Assignments</h4>
                                        <a href="../assignments/create.php?class_id=<?php echo $selected_class['id']; ?>" 
                                           class="inline-flex items-center rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                                            <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                            </svg>
                                            Create Assignment
                                        </a>
                                    </div>
                                    
                                    <?php if (empty($class_assignments)): ?>
                                        <div class="text-center py-12">
                                            <div class="text-gray-400 text-5xl mb-4">📝</div>
                                            <h5 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No assignments yet</h5>
                                            <p class="text-gray-600 dark:text-gray-300 mb-4">Create your first assignment to get started</p>
                                            <a href="../assignments/create.php?class_id=<?php echo $selected_class['id']; ?>" 
                                               class="inline-flex items-center rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                                                Create Assignment
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="grid gap-4">
                                            <?php foreach ($class_assignments as $assignment): ?>
                                                <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow dark:border-gray-700">
                                                    <div class="flex items-start justify-between">
                                                        <div class="flex-1">
                                                            <h5 class="text-lg font-semibold text-gray-900 dark:text-white">
                                                                <?php echo htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </h5>
                                                            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                                                <?php echo htmlspecialchars($assignment['description'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </p>
                                                            
                                                            <div class="mt-4 flex flex-wrap gap-4 text-sm text-gray-500 dark:text-gray-400">
                                                                <span class="flex items-center gap-1">
                                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                    </svg>
                                                                    Due: <?php echo date('M j, Y g:i A', strtotime($assignment['deadline'])); ?>
                                                                </span>
                                                                <span class="flex items-center gap-1">
                                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                                    </svg>
                                                                    <?php echo $assignment['total_submissions']; ?>/<?php echo $assignment['total_students']; ?> submitted
                                                                </span>
                                                                <span class="flex items-center gap-1">
                                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                                    </svg>
                                                                    <?php echo $assignment['graded_submissions']; ?> graded
                                                                </span>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="flex gap-2 ml-4">
                                                            <a href="../assignments/view.php?id=<?php echo $assignment['id']; ?>" 
                                                               class="inline-flex items-center rounded-md bg-blue-50 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-300">
                                                                View
                                                            </a>
                                                            <a href="../assignments/edit.php?id=<?php echo $assignment['id']; ?>" 
                                                               class="inline-flex items-center rounded-md bg-yellow-50 px-3 py-2 text-sm font-medium text-yellow-700 hover:bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-300">
                                                                Edit
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Analytics Tab -->
                                <div id="content-analytics" class="tab-content hidden">
                                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Class Analytics</h4>
                                    
                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                        <!-- Grade Distribution Chart -->
                                        <div class="bg-gray-50 rounded-xl p-6 dark:bg-gray-700/50">
                                            <h5 class="text-md font-semibold text-gray-900 dark:text-white mb-4">Grade Distribution</h5>
                                            <div class="h-64">
                                                <canvas id="gradeChart"></canvas>
                                            </div>
                                        </div>
                                        
                                        <!-- Submission Timeline -->
                                        <div class="bg-gray-50 rounded-xl p-6 dark:bg-gray-700/50">
                                            <h5 class="text-md font-semibold text-gray-900 dark:text-white mb-4">Assignment Progress</h5>
                                            <div class="h-64">
                                                <canvas id="progressChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Detailed Stats -->
                                    <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 text-center dark:bg-gray-800 dark:ring-white/10">
                                            <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Completion Rate</h6>
                                            <p class="text-3xl font-bold text-green-600 dark:text-green-400">
                                                <?php 
                                                $completion_rate = 0;
                                                if ($class_analytics['total_assignments'] > 0 && $class_analytics['total_students'] > 0) {
                                                    $expected_submissions = $class_analytics['total_assignments'] * $class_analytics['total_students'];
                                                    $completion_rate = ($class_analytics['total_submissions'] / $expected_submissions) * 100;
                                                }
                                                echo number_format($completion_rate, 1) . '%';
                                                ?>
                                            </p>
                                        </div>
                                        
                                        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 text-center dark:bg-gray-800 dark:ring-white/10">
                                            <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Average Performance</h6>
                                            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                                <?php echo $class_analytics['class_average'] ? number_format($class_analytics['class_average'], 1) . '%' : 'N/A'; ?>
                                            </p>
                                        </div>
                                        
                                        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 text-center dark:bg-gray-800 dark:ring-white/10">
                                            <h6 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Engagement Score</h6>
                                            <p class="text-3xl font-bold text-purple-600 dark:text-purple-400">
                                                <?php 
                                                $engagement_score = 0;
                                                if (count($class_students) > 0) {
                                                    $active_students = 0;
                                                    foreach ($class_students as $student) {
                                                        if ($student['total_submissions'] > 0) $active_students++;
                                                    }
                                                    $engagement_score = ($active_students / count($class_students)) * 100;
                                                }
                                                echo number_format($engagement_score, 1) . '%';
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Tab functionality
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active classes from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-brand-500', 'text-brand-600', 'dark:text-brand-400');
                button.classList.add('border-transparent', 'text-gray-500', 'dark:text-gray-400');
            });
            
            // Show selected tab content
            document.getElementById(`content-${tabName}`).classList.remove('hidden');
            
            // Add active class to selected tab
            const activeTab = document.getElementById(`tab-${tabName}`);
            activeTab.classList.add('border-brand-500', 'text-brand-600', 'dark:text-brand-400');
            activeTab.classList.remove('border-transparent', 'text-gray-500', 'dark:text-gray-400');
        }

        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showNotification('Class code copied to clipboard!', 'success');
            }).catch(() => {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showNotification('Class code copied!', 'success');
            });
        }

        // Show notification
        function showNotification(message, type = 'info') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-600' : type === 'error' ? 'bg-red-600' : 'bg-blue-600';
            toast.className = `fixed top-4 right-4 z-50 rounded-lg ${bgColor} px-4 py-2 text-sm text-white shadow-lg transition-all duration-300`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Student management functions
        function viewStudentProfile(studentId) {
            window.location.href = `../students/profile.php?id=${studentId}`;
        }

        function removeStudent(studentId) {
            if (confirm('Are you sure you want to remove this student from the class?')) {
                // Implementation for removing student
                showNotification('Student removal functionality would be implemented here', 'info');
            }
        }

        // function exportStudentRoster() {
        //     showNotification('Export functionality would be implemented here', 'info');
        // }

        function bulkAction() {
            showNotification('Bulk action functionality would be implemented here', 'info');
        }

        // Select all checkbox functionality
        document.getElementById('select-all')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Initialize charts for analytics tab
        document.addEventListener('DOMContentLoaded', function() {
            // Sample data - in real implementation, this would come from PHP
            const gradeData = {
                labels: ['A (90-100)', 'B (80-89)', 'C (70-79)', 'D (60-69)', 'F (0-59)'],
                datasets: [{
                    data: [25, 35, 20, 15, 5],
                    backgroundColor: [
                        '#10B981', '#3B82F6', '#F59E0B', '#EF4444', '#6B7280'
                    ]
                }]
            };

            const progressData = {
                labels: <?php echo json_encode(array_map(function($a) { return substr($a['title'], 0, 20) . '...'; }, array_slice($class_assignments, 0, 6))); ?>,
                datasets: [{
                    label: 'Submitted',
                    data: <?php echo json_encode(array_map(function($a) { return $a['total_submissions']; }, array_slice($class_assignments, 0, 6))); ?>,
                    backgroundColor: '#3B82F6'
                }, {
                    label: 'Total Students',
                    data: <?php echo json_encode(array_map(function($a) { return $a['total_students']; }, array_slice($class_assignments, 0, 6))); ?>,
                    backgroundColor: '#E5E7EB'
                }]
            };

            // Initialize charts when analytics tab is first viewed
            let chartsInitialized = false;
            document.getElementById('tab-analytics').addEventListener('click', function() {
                if (!chartsInitialized) {
                    setTimeout(() => {
                        const gradeCtx = document.getElementById('gradeChart');
                        const progressCtx = document.getElementById('progressChart');
                        
                        if (gradeCtx && progressCtx) {
                            new Chart(gradeCtx, {
                                type: 'doughnut',
                                data: gradeData,
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'bottom'
                                        }
                                    }
                                }
                            });

                            new Chart(progressCtx, {
                                type: 'bar',
                                data: progressData,
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: {
                                        y: {
                                            beginAtZero: true
                                        }
                                    }
                                }
                            });
                            
                            chartsInitialized = true;
                        }
                    }, 100);
                }
            });
        });
    </script>
</body>
</html>
