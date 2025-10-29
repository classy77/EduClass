<?php
session_start();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

$error_message = '';
$success_message = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'exists':
            $error_message = 'An account with this email already exists. Please try logging in instead.';
            break;
        case 'weak_password':
            $error_message = 'Password does not meet security requirements. Please choose a stronger password.';
            break;
        case 'required':
            $error_message = 'Please fill in all required fields correctly.';
            break;
        case 'csrf':
            $error_message = 'Security token mismatch. Please try again.';
            break;
        default:
            $error_message = 'Registration failed. Please check your information and try again.';
    }
}
if (isset($_GET['success'])) {
    $success_message = 'Account created successfully! Please check your email to verify your account.';
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - EduClass</title>
    <meta name="description" content="Join EduClass - Create your account to access courses and connect with educators.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef6ff',
                            500: '#2f74ff',
                            600: '#1f5aea',
                            700: '#1a49bf'
                        }
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.3s ease-out'
                    }
                }
            },
            darkMode: 'class'
        }
    </script>
    
    <!-- Security meta tags -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com;">
</head>
<body class="h-full bg-gradient-to-br from-green-50 via-white to-blue-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
    
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-brand-600 focus:px-3 focus:py-2 focus:text-sm focus:text-white focus:outline-none focus:ring-2 focus:ring-white/50">
        Skip to main content
    </a>

    <div class="flex min-h-full flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <!-- Logo/Brand -->
            <div class="flex justify-center">
                <a href="index.php" class="flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded-lg p-2" aria-label="Go to EduClass homepage">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-brand-600 dark:text-brand-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span class="text-2xl font-bold text-gray-900 dark:text-white">EduClass</span>
                </a>
            </div>
            
            <h1 class="mt-6 text-center text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Create your account
            </h1>
            <p class="mt-2 text-center text-sm text-gray-600 dark:text-gray-300">
                Already have an account?
                <a href="login.php" class="font-semibold text-brand-600 hover:text-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded dark:text-brand-400 dark:hover:text-brand-300">
                    Sign in here
                </a>
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white px-6 py-12 shadow-xl ring-1 ring-gray-900/5 sm:rounded-lg dark:bg-gray-800 dark:ring-white/10">
                
                <!-- Error/Success Messages -->
                <?php if ($error_message): ?>
                <div role="alert" class="mb-6 rounded-md bg-red-50 border border-red-200 p-4 dark:bg-red-900/20 dark:border-red-800/50">
                    <div class="flex">
                        <svg class="h-5 w-5 text-red-400 dark:text-red-300 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                        </svg>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-800 dark:text-red-200">
                                <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                <div role="alert" class="mb-6 rounded-md bg-green-50 border border-green-200 p-4 dark:bg-green-900/20 dark:border-green-800/50">
                    <div class="flex">
                        <svg class="h-5 w-5 text-green-400 dark:text-green-300 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" />
                        </svg>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-800 dark:text-green-200">
                                <?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Registration Form -->
                <form id="main-content" class="space-y-6" action="auth/register_process.php" method="POST" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <!-- Full Name Field -->
                    <div>
                        <label for="name" class="block text-sm font-medium leading-6 text-gray-900 dark:text-gray-100">
                            Full Name *
                        </label>
                        <div class="mt-2">
                            <input id="name" 
                                   name="name" 
                                   type="text" 
                                   autocomplete="name"
                                   spellcheck="false"
                                   required
                                   minlength="2"
                                   maxlength="50"
                                   aria-describedby="name-error"
                                   class="block w-full rounded-md border-0 px-3 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-600 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 disabled:ring-gray-200 sm:text-sm sm:leading-6 dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600 dark:placeholder:text-gray-400 dark:focus:ring-brand-400"
                                   placeholder="Enter your full name"
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                        </div>
                        <div id="name-error" class="mt-1 text-sm text-red-600 dark:text-red-400" aria-live="polite"></div>
                    </div>

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-sm font-medium leading-6 text-gray-900 dark:text-gray-100">
                            Email Address *
                        </label>
                        <div class="mt-2">
                            <input id="email" 
                                   name="email" 
                                   type="email" 
                                   autocomplete="username email"
                                   spellcheck="false"
                                   required
                                   aria-describedby="email-error"
                                   class="block w-full rounded-md border-0 px-3 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-600 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 disabled:ring-gray-200 sm:text-sm sm:leading-6 dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600 dark:placeholder:text-gray-400 dark:focus:ring-brand-400"
                                   placeholder="Enter your email address"
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                        </div>
                        <div id="email-error" class="mt-1 text-sm text-red-600 dark:text-red-400" aria-live="polite"></div>
                    </div>

                    <!-- Password Field with Strength Indicator -->
                    <div>
                        <label for="password" class="block text-sm font-medium leading-6 text-gray-900 dark:text-gray-100">
                            Password *
                        </label>
                        <div class="mt-2 relative">
                            <input id="password" 
                                   name="password" 
                                   type="password" 
                                   autocomplete="new-password"
                                   required
                                   minlength="8"
                                   aria-describedby="password-error password-requirements"
                                   class="block w-full rounded-md border-0 px-3 py-2 pr-12 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-600 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 disabled:ring-gray-200 sm:text-sm sm:leading-6 dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600 dark:placeholder:text-gray-400 dark:focus:ring-brand-400"
                                   placeholder="Create a strong password">
                            
                            <!-- Show/Hide Password Toggle -->
                            <button type="button" 
                                    id="toggle-password"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded"
                                    aria-label="Show password">
                                <svg id="eye-open" class="h-5 w-5 text-gray-400 hover:text-gray-600 dark:text-gray-300 dark:hover:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eye-closed" class="hidden h-5 w-5 text-gray-400 hover:text-gray-600 dark:text-gray-300 dark:hover:text-gray-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" />
                                </svg>
                            </button>
                        </div>
                        
                        <!-- Password Strength Indicator -->
                        <div class="mt-2">
                            <div class="flex gap-1">
                                <div id="strength-1" class="h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-colors duration-300"></div>
                                <div id="strength-2" class="h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-colors duration-300"></div>
                                <div id="strength-3" class="h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-colors duration-300"></div>
                                <div id="strength-4" class="h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-colors duration-300"></div>
                            </div>
                            <p id="strength-text" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Password strength: <span id="strength-level">Weak</span></p>
                        </div>

                        <!-- Password Requirements -->
                        <div id="password-requirements" class="mt-3 hidden space-y-1 text-xs text-gray-600 dark:text-gray-300">
                            <p class="font-medium">Password must contain:</p>
                            <div class="space-y-1">
                                <div id="req-length" class="flex items-center gap-2">
                                    <svg class="h-3 w-3 text-red-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                    </svg>
                                    <span>At least 8 characters</span>
                                </div>
                                <div id="req-uppercase" class="flex items-center gap-2">
                                    <svg class="h-3 w-3 text-red-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                    </svg>
                                    <span>One uppercase letter (A-Z)</span>
                                </div>
                                <div id="req-lowercase" class="flex items-center gap-2">
                                    <svg class="h-3 w-3 text-red-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                    </svg>
                                    <span>One lowercase letter (a-z)</span>
                                </div>
                                <div id="req-number" class="flex items-center gap-2">
                                    <svg class="h-3 w-3 text-red-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                    </svg>
                                    <span>One number (0-9)</span>
                                </div>
                                <div id="req-special" class="flex items-center gap-2">
                                    <svg class="h-3 w-3 text-red-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                    </svg>
                                    <span>One special character (@$!%*?&)</span>
                                </div>
                            </div>
                        </div>
                        
                        <div id="password-error" class="mt-1 text-sm text-red-600 dark:text-red-400" aria-live="polite"></div>
                    </div>

                    <!-- Role Selection -->
                    <fieldset>
                        <legend class="block text-sm font-medium leading-6 text-gray-900 dark:text-gray-100 mb-3">
                            Select Your Role *
                        </legend>
                        <div class="space-y-3">
                            <div class="relative flex items-start">
                                <div class="flex h-6 items-center">
                                    <input id="teacher" 
                                           name="role" 
                                           type="radio" 
                                           value="teacher"
                                           required
                                           aria-describedby="role-error"
                                           class="h-4 w-4 border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-brand-400">
                                </div>
                                <div class="ml-3 text-sm leading-6">
                                    <label for="teacher" class="font-medium text-gray-900 cursor-pointer dark:text-gray-100">Teacher</label>
                                    <p class="text-gray-500 dark:text-gray-400">Create and manage courses, assignments, and student progress</p>
                                </div>
                            </div>
                            <div class="relative flex items-start">
                                <div class="flex h-6 items-center">
                                    <input id="student" 
                                           name="role" 
                                           type="radio" 
                                           value="student"
                                           required
                                           aria-describedby="role-error"
                                           class="h-4 w-4 border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-brand-400">
                                </div>
                                <div class="ml-3 text-sm leading-6">
                                    <label for="student" class="font-medium text-gray-900 cursor-pointer dark:text-gray-100">Student</label>
                                    <p class="text-gray-500 dark:text-gray-400">Access courses, submit assignments, and track your learning progress</p>
                                </div>
                            </div>
                        </div>
                        <div id="role-error" class="mt-1 text-sm text-red-600 dark:text-red-400" aria-live="polite"></div>
                    </fieldset>

                    <!-- Terms Agreement -->
                    <div class="flex items-start">
                        <div class="flex h-6 items-center">
                            <input id="terms" 
                                   name="terms" 
                                   type="checkbox" 
                                   required
                                   aria-describedby="terms-error"
                                   class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-brand-400">
                        </div>
                        <div class="ml-3 text-sm leading-6">
                            <label for="terms" class="text-gray-900 cursor-pointer dark:text-gray-100">
                                I agree to the <a href="terms.php" class="font-semibold text-brand-600 hover:text-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded dark:text-brand-400 dark:hover:text-brand-300" target="_blank">Terms of Service</a> and <a href="privacy.php" class="font-semibold text-brand-600 hover:text-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded dark:text-brand-400 dark:hover:text-brand-300" target="_blank">Privacy Policy</a> *
                            </label>
                        </div>
                    </div>
                    <div id="terms-error" class="mt-1 text-sm text-red-600 dark:text-red-400" aria-live="polite"></div>

                    <!-- Submit Button -->
                    <div>
                        <button type="submit" 
                                id="submit-button"
                                class="flex w-full justify-center rounded-md bg-brand-600 px-3 py-2 text-sm font-semibold leading-6 text-white shadow-sm hover:bg-brand-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-500 dark:disabled:bg-gray-600 transition-colors duration-200">
                            <span id="button-text">Create Account</span>
                            <svg id="loading-spinner" class="hidden animate-spin ml-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Divider -->
                    <div class="relative my-6">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300 dark:border-gray-600"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="bg-white px-2 text-gray-500 dark:bg-gray-800 dark:text-gray-400">Or sign up with</span>
                        </div>
                    </div>

                    <!-- Google OAuth Button -->
                    <div>
                        <a href="auth/google_oauth.php?action=register" 
                           class="flex w-full items-center justify-center gap-3 rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 transition-colors duration-200 dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600 dark:hover:bg-gray-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                            </svg>
                            <span>Continue with Google</span>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Enhanced form validation and UX
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const roleInputs = document.querySelectorAll('input[name="role"]');
            const termsInput = document.getElementById('terms');
            const togglePassword = document.getElementById('toggle-password');
            const eyeOpen = document.getElementById('eye-open');
            const eyeClosed = document.getElementById('eye-closed');
            const submitButton = document.getElementById('submit-button');
            const buttonText = document.getElementById('button-text');
            const loadingSpinner = document.getElementById('loading-spinner');
            const passwordRequirements = document.getElementById('password-requirements');

            // Password visibility toggle
            togglePassword?.addEventListener('click', function() {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                eyeOpen.classList.toggle('hidden', isPassword);
                eyeClosed.classList.toggle('hidden', !isPassword);
                this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            });

            // Show password requirements on focus
            passwordInput?.addEventListener('focus', function() {
                passwordRequirements.classList.remove('hidden');
            });

            // Validation functions
            function validateEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }

            function validateName(name) {
                return name.length >= 2 && name.length <= 50 && /^[a-zA-Z\s'-]+$/.test(name);
            }

            function validatePassword(password) {
                const minLength = 8;
                const hasUppercase = /[A-Z]/.test(password);
                const hasLowercase = /[a-z]/.test(password);
                const hasNumbers = /\d/.test(password);
                const hasSpecialChar = /[@$!%*?&]/.test(password);

                return {
                    length: password.length >= minLength,
                    uppercase: hasUppercase,
                    lowercase: hasLowercase,
                    number: hasNumbers,
                    special: hasSpecialChar,
                    isValid: password.length >= minLength && hasUppercase && hasLowercase && hasNumbers && hasSpecialChar
                };
            }

            function showError(inputElement, message) {
                const errorElement = document.getElementById(inputElement.id + '-error');
                if (errorElement) {
                    errorElement.textContent = message;
                    inputElement.setAttribute('aria-invalid', 'true');
                    inputElement.classList.add('ring-red-500', 'focus:ring-red-500');
                    inputElement.classList.remove('ring-gray-300', 'focus:ring-brand-600');
                }
            }

            function clearError(inputElement) {
                const errorElement = document.getElementById(inputElement.id + '-error');
                if (errorElement) {
                    errorElement.textContent = '';
                    inputElement.setAttribute('aria-invalid', 'false');
                    inputElement.classList.remove('ring-red-500', 'focus:ring-red-500');
                    inputElement.classList.add('ring-gray-300', 'focus:ring-brand-600');
                }
            }

            function updateRequirement(requirementId, isValid) {
                const element = document.getElementById(requirementId);
                const svg = element.querySelector('svg');
                
                if (isValid) {
                    svg.classList.remove('text-red-500');
                    svg.classList.add('text-green-500');
                    svg.innerHTML = '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.236 4.53L8.23 10.661a.75.75 0 00-1.214.882l1.617 2.268a.75.75 0 001.214 0l3.857-5.398z" clip-rule="evenodd" />';
                } else {
                    svg.classList.remove('text-green-500');
                    svg.classList.add('text-red-500');
                    svg.innerHTML = '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />';
                }
            }

            function updatePasswordStrength(validation) {
                const strengthBars = [
                    document.getElementById('strength-1'),
                    document.getElementById('strength-2'),
                    document.getElementById('strength-3'),
                    document.getElementById('strength-4')
                ];
                const strengthLevel = document.getElementById('strength-level');

                // Reset all bars
                strengthBars.forEach(bar => {
                    bar.className = 'h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-colors duration-300';
                });

                let score = 0;
                if (validation.length) score++;
                if (validation.uppercase) score++;
                if (validation.lowercase) score++;
                if (validation.number && validation.special) score++;

                const colors = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-green-500'];
                const levels = ['Weak', 'Fair', 'Good', 'Strong'];

                for (let i = 0; i < score; i++) {
                    strengthBars[i].classList.remove('bg-gray-200', 'dark:bg-gray-600');
                    strengthBars[i].classList.add(colors[score - 1]);
                }

                strengthLevel.textContent = levels[score - 1] || 'Weak';
                strengthLevel.className = `text-${colors[score - 1]?.replace('bg-', '') || 'red-500'}`;
            }

            // Real-time validation
            nameInput?.addEventListener('blur', function() {
                if (this.value && !validateName(this.value)) {
                    showError(this, 'Please enter a valid name (2-50 characters, letters only).');
                } else {
                    clearError(this);
                }
            });

            emailInput?.addEventListener('blur', function() {
                if (this.value && !validateEmail(this.value)) {
                    showError(this, 'Please enter a valid email address.');
                } else {
                    clearError(this);
                }
            });

            passwordInput?.addEventListener('input', function() {
                const validation = validatePassword(this.value);
                
                // Update requirements
                updateRequirement('req-length', validation.length);
                updateRequirement('req-uppercase', validation.uppercase);
                updateRequirement('req-lowercase', validation.lowercase);
                updateRequirement('req-number', validation.number);
                updateRequirement('req-special', validation.special);

                // Update strength indicator
                updatePasswordStrength(validation);

                // Clear error if password is now valid
                if (validation.isValid) {
                    clearError(this);
                }
            });

            // Form submission with comprehensive validation
            form?.addEventListener('submit', function(e) {
                let isValid = true;

                // Validate name
                if (!nameInput.value) {
                    showError(nameInput, 'Full name is required.');
                    isValid = false;
                } else if (!validateName(nameInput.value)) {
                    showError(nameInput, 'Please enter a valid name (2-50 characters, letters only).');
                    isValid = false;
                }

                // Validate email
                if (!emailInput.value) {
                    showError(emailInput, 'Email address is required.');
                    isValid = false;
                } else if (!validateEmail(emailInput.value)) {
                    showError(emailInput, 'Please enter a valid email address.');
                    isValid = false;
                }

                // Validate password
                const passwordValidation = validatePassword(passwordInput.value);
                if (!passwordInput.value) {
                    showError(passwordInput, 'Password is required.');
                    isValid = false;
                } else if (!passwordValidation.isValid) {
                    showError(passwordInput, 'Password does not meet security requirements.');
                    isValid = false;
                }

                // Validate role selection
                const selectedRole = [...roleInputs].find(input => input.checked);
                if (!selectedRole) {
                    document.getElementById('role-error').textContent = 'Please select your role.';
                    isValid = false;
                } else {
                    document.getElementById('role-error').textContent = '';
                }

                // Validate terms agreement
                if (!termsInput.checked) {
                    document.getElementById('terms-error').textContent = 'You must agree to the Terms of Service and Privacy Policy.';
                    isValid = false;
                } else {
                    document.getElementById('terms-error').textContent = '';
                }

                if (!isValid) {
                    e.preventDefault();
                    return;
                }

                // Show loading state
                submitButton.disabled = true;
                buttonText.textContent = 'Creating Account...';
                loadingSpinner.classList.remove('hidden');
            });

            // Clear errors on input
            [nameInput, emailInput, passwordInput].forEach(input => {
                input?.addEventListener('input', function() {
                    if (this.getAttribute('aria-invalid') === 'true') {
                        clearError(this);
                    }
                });
            });

            // Clear role error on selection
            roleInputs.forEach(input => {
                input.addEventListener('change', function() {
                    document.getElementById('role-error').textContent = '';
                });
            });

            // Clear terms error on agreement
            termsInput?.addEventListener('change', function() {
                document.getElementById('terms-error').textContent = '';
            });
        });
    </script>
</body>
</html>
