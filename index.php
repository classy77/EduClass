<!DOCTYPE html>
<html lang="en" class="h-full scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>EduClass - Online Learning Platform</title>

  <!-- Tailwind (Play CDN: dev use). For production, use a build step. -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    // Tailwind config (optional) — extend your brand colors
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              50: '#eef6ff',
              100: '#d9eaff',
              200: '#b3d5ff',
              300: '#86b9ff',
              400: '#5595ff',
              500: '#2f74ff',
              600: '#1f5aea',
              700: '#1a49bf',
              800: '#193f98',
              900: '#183875'
            }
          }
        }
      },
      darkMode: 'class'
    }
  </script>

  <!-- Site overrides (optional) -->
  <link rel="stylesheet" href="css/style.css" />
</head>
<body class="min-h-full bg-gray-50 text-gray-900 antialiased selection:bg-blue-200 selection:text-blue-900 dark:bg-gray-900 dark:text-gray-100">

  <!-- Skip link -->
  <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:text-blue-700 shadow dark:focus:bg-gray-800 dark:focus:text-blue-300">
    Skip to content
  </a>

  <!-- Navigation -->
  <header class="bg-blue-600 text-white shadow-lg dark:bg-blue-700">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between">
        <!-- Brand -->
        <a href="/" class="flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-white/60 rounded">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6l9 4.5-9 4.5L3 10.5 12 6zm0 6v7.5" />
          </svg>
          <span class="text-lg font-bold tracking-tight">EduClass</span>
        </a>

        <!-- Desktop actions -->
        <nav class="hidden items-center gap-4 md:flex" aria-label="Primary">
          <a href="login.php" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-medium hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
            Login
          </a>
          <a href="register.php" class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-sm font-medium hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
            Register
          </a>
          <button id="themeToggle" type="button" class="inline-flex items-center rounded-md bg-white/15 px-3 py-2 text-sm font-medium hover:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
            Toggle theme
          </button>
        </nav>

        <!-- Mobile menu button -->
        <button id="menuButton" class="md:hidden inline-flex items-center justify-center rounded-md p-2 focus:outline-none focus:ring-2 focus:ring-white/70 hover:bg-white/10" aria-controls="mobileMenu" aria-expanded="false" aria-label="Open main menu">
          <svg id="iconOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <svg id="iconClose" class="hidden h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M6 18L18 6M6 6l12 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- Mobile menu -->
    <nav id="mobileMenu" class="md:hidden hidden" aria-label="Mobile">
      <div class="space-y-1 px-4 pb-4 pt-2">
        <a href="login.php" class="block rounded-md px-3 py-2 text-base font-medium hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/70">Login</a>
        <a href="register.php" class="block rounded-md px-3 py-2 text-base font-medium hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/70">Register</a>
        <button id="themeToggleMobile" type="button" class="mt-1 w-full rounded-md bg-white/15 px-3 py-2 text-left text-base font-medium hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white/70">Toggle theme</button>
      </div>
    </nav>
  </header>

  <!-- Hero -->
  <main id="main" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 md:py-16">
    <section class="text-center">
      <h1 class="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl md:text-6xl dark:text-white">
        Welcome to <span class="text-blue-600 dark:text-blue-400">EduClass</span>
      </h1>
      <p class="mx-auto mt-4 max-w-3xl text-base text-gray-600 sm:text-lg md:mt-6 md:text-xl dark:text-gray-300">
        A comprehensive online learning platform for teachers and students to connect, share resources, and manage assignments effectively.
      </p>
      <div class="mx-auto mt-6 flex max-w-md justify-center gap-3 md:mt-8">
        <a href="register.php" class="inline-flex w-full items-center justify-center rounded-md bg-blue-600 px-6 py-3 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 md:w-auto">
          Get Started
        </a>
        <a href="login.php" class="inline-flex w-full items-center justify-center rounded-md bg-white px-6 py-3 text-base font-medium text-blue-700 ring-1 ring-blue-200 hover:bg-blue-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 dark:bg-transparent dark:text-blue-300 dark:ring-blue-700/60 md:w-auto">
          Sign in
        </a>
      </div>

      <!-- Decorative grid/cards -->
      <div class="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-6 shadow ring-1 ring-gray-100 transition hover:shadow-md dark:bg-gray-800 dark:ring-white/10">
          <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">📚</span>
            <h3 class="text-lg font-semibold">For Teachers</h3>
          </div>
          <ul class="mt-4 list-none space-y-2 text-gray-600 dark:text-gray-300">
            <li>✓ Create and manage classes</li>
            <li>✓ Post announcements</li>
            <li>✓ Upload study materials</li>
            <li>✓ Create assignments</li>
            <li>✓ Grade student work</li>
          </ul>
        </div>

        <div class="rounded-xl bg-white p-6 shadow ring-1 ring-gray-100 transition hover:shadow-md dark:bg-gray-800 dark:ring-white/10">
          <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300">🎓</span>
            <h3 class="text-lg font-semibold">For Students</h3>
          </div>
          <ul class="mt-4 list-none space-y-2 text-gray-600 dark:text-gray-300">
            <li>✓ Join classes with codes</li>
            <li>✓ View announcements</li>
            <li>✓ Access study materials</li>
            <li>✓ Submit assignments</li>
            <li>✓ Chat with classmates</li>
          </ul>
        </div>

        <div class="rounded-xl bg-white p-6 shadow ring-1 ring-gray-100 transition hover:shadow-md dark:bg-gray-800 dark:ring-white/10">
          <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">⚙️</span>
            <h3 class="text-lg font-semibold">Platform Features</h3>
          </div>
          <ul class="mt-4 list-none space-y-2 text-gray-600 dark:text-gray-300">
            <li>✓ Email notifications</li>
            <li>✓ File uploads</li>
            <li>✓ Responsive design</li>
            <li>✓ Secure authentication</li>
            <li>✓ Real-time updates</li>
          </ul>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="border-t border-gray-200 bg-white py-8 dark:border-white/10 dark:bg-gray-900">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 sm:flex-row sm:px-6 lg:px-8">
      <p class="text-sm text-gray-500 dark:text-gray-400">© 2025 EduClass. All rights reserved.</p>
      <nav class="flex items-center gap-4" aria-label="Footer">
        <a href="privacy.php" class="text-sm text-gray-600 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 dark:text-gray-300 dark:hover:text-white">Privacy</a>
        <a href="terms.php" class="text-sm text-gray-600 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 dark:text-gray-300 dark:hover:text-white">Terms</a>
      </nav>
    </div>
  </footer>

  <script>
    // Mobile menu toggle
    const menuBtn = document.getElementById('menuButton');
    const mobileMenu = document.getElementById('mobileMenu');
    const iconOpen = document.getElementById('iconOpen');
    const iconClose = document.getElementById('iconClose');

    menuBtn?.addEventListener('click', () => {
      const open = mobileMenu.classList.toggle('hidden') === false; // after toggle, hidden removed => open
      const expanded = !mobileMenu.classList.contains('hidden');
      menuBtn.setAttribute('aria-expanded', String(expanded));
      iconOpen.classList.toggle('hidden', expanded);
      iconClose.classList.toggle('hidden', !expanded);
    });

    // Dark mode toggle (persists)
    const htmlEl = document.documentElement;
    const toggleButtons = [document.getElementById('themeToggle'), document.getElementById('themeToggleMobile')];

    const setTheme = (mode) => {
      if (mode === 'dark') {
        htmlEl.classList.add('dark');
        localStorage.setItem('theme', 'dark');
      } else {
        htmlEl.classList.remove('dark');
        localStorage.setItem('theme', 'light');
      }
    };

    // initialize from prefers-color-scheme or saved preference
    const saved = localStorage.getItem('theme');
    if (saved) {
      setTheme(saved);
    } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
      setTheme('dark');
    }

    toggleButtons.forEach(btn => btn?.addEventListener('click', () => {
      const isDark = htmlEl.classList.contains('dark');
      setTheme(isDark ? 'light' : 'dark');
    }));
  </script>
</body>
</html>
