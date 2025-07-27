<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EduClass</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Create your account
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    <a href="login.php" class="font-medium text-blue-600 hover:text-blue-500">
                        Already have an account? Sign in
                    </a>
                </p>
            </div>
            <form class="mt-8 space-y-6" action="auth/register_process.php" method="POST">
                <div class="rounded-md shadow-sm -space-y-px">
                    <div>
                        <input type="text" name="name" required 
                               class="relative block w-full px-3 py-2 border border-gray-300 rounded-t-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Full Name">
                    </div>
                    <div>
                        <input type="email" name="email" required
                               class="relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Email address">
                    </div>
                    <div>
                        <input type="password" name="password" required
                               class="relative block w-full px-3 py-2 border border-gray-300 rounded-b-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Password">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Role:</label>
                    <div class="space-y-2">
                        <div class="flex items-center">
                            <input type="radio" name="role" value="teacher" id="teacher" 
                                   class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300">
                            <label for="teacher" class="ml-3 block text-sm font-medium text-gray-700">
                                Teacher
                            </label>
                        </div>
                        <div class="flex items-center">
                            <input type="radio" name="role" value="student" id="student"
                                   class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300">
                            <label for="student" class="ml-3 block text-sm font-medium text-gray-700">
                                Student
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <button type="submit" 
                            class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Register
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
