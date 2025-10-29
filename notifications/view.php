<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Mark notification as read if ID is provided
if (isset($_GET['mark_read']) && !empty($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    header('Location: view.php');
    exit;
}

// Fetch all notifications for the user
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread notifications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-<?= $_SESSION['role'] === 'teacher' ? 'blue' : 'green' ?>-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass - Notifications</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard/<?= $_SESSION['role'] ?>.php" class="hover:text-gray-300">Dashboard</a>
                    <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-8 px-4">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-900">Your Notifications</h2>
            <p class="text-gray-600">You have <?= $unread_count ?> unread notification<?= $unread_count != 1 ? 's' : '' ?></p>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="bg-white p-8 rounded-lg shadow text-center">
                <div class="text-gray-400 text-5xl mb-4">🔔</div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No notifications yet</h3>
                <p class="text-gray-600">You'll see notifications here when there are updates in your classes.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($notifications as $notification): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 <?= $notification['is_read'] ? 'opacity-75' : '' ?>">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                    <?php if (!$notification['is_read']): ?>
                                        <span class="inline-block w-2 h-2 bg-blue-600 rounded-full mr-2"></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($notification['title']) ?>
                                </h3>
                                <p class="text-gray-700 mb-3"><?= htmlspecialchars($notification['message']) ?></p>
                                <div class="flex items-center space-x-4 text-sm text-gray-500">
                                    <span><?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?></span>
                                    <span class="px-2 py-1 bg-gray-100 rounded text-xs">
                                        <?= ucfirst($notification['type']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php if (!$notification['is_read']): ?>
                                <a href="?mark_read=<?= $notification['id'] ?>" 
                                   class="text-blue-600 hover:text-blue-800 text-sm">
                                    Mark as read
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
