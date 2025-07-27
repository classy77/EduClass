<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduClass - Online Learning Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold">EduClass</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="login.php" class="bg-blue-700 hover:bg-blue-800 px-4 py-2 rounded-md">Login</a>
                    <a href="register.php" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded-md">Register</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <h2 class="text-4xl font-extrabold text-gray-900 sm:text-5xl md:text-6xl">
                Welcome to <span class="text-blue-600">EduClass</span>
            </h2>
            <p class="mt-3 max-w-md mx-auto text-base text-gray-500 sm:text-lg md:mt-5 md:text-xl md:max-w-3xl">
                A comprehensive online learning platform for teachers and students to connect, share resources, and manage assignments effectively.
            </p>
            <div class="mt-5 max-w-md mx-auto sm:flex sm:justify-center md:mt-8">
                <div class="rounded-md shadow">
                    <a href="register.php" class="w-full flex items-center justify-center px-8 py-3 border border-transparent text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 md:py-4 md:text-lg md:px-10">
                        Get Started
                    </a>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="mt-20">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">For Teachers</h3>
                    <ul class="text-gray-600 space-y-2">
                        <li>✓ Create and manage classes</li>
                        <li>✓ Post announcements</li>
                        <li>✓ Upload study materials</li>
                        <li>✓ Create assignments</li>
                        <li>✓ Grade student work</li>
                    </ul>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">For Students</h3>
                    <ul class="text-gray-600 space-y-2">
                        <li>✓ Join classes with codes</li>
                        <li>✓ View announcements</li>
                        <li>✓ Access study materials</li>
                        <li>✓ Submit assignments</li>
                        <li>✓ Chat with classmates</li>
                    </ul>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Platform Features</h3>
                    <ul class="text-gray-600 space-y-2">
                        <li>✓ Email notifications</li>
                        <li>✓ File uploads</li>
                        <li>✓ Responsive design</li>
                        <li>✓ Secure authentication</li>
                        <li>✓ Real-time updates</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
