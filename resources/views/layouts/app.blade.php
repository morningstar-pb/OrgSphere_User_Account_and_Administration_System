<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" href="{{ config('branding.logo_url', asset('images/system-logo.png')) }}">
    <script>
        const savedTheme = localStorage.getItem('ieti_theme');
        if (savedTheme === 'light' || savedTheme === 'dark') {
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        }
    </script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            color-scheme: light;
            --portal-accent: #2563eb;
            --portal-accent-hover: #1d4ed8;
            --portal-page-bg: #f4f7fb;
            --portal-surface: #ffffff;
            --portal-border: #e2e8f0;
            --portal-shadow: 0 10px 28px rgba(15, 23, 42, .06);
        }

        [data-bs-theme="dark"] {
            color-scheme: dark;
            --portal-accent: #7aa7ff;
            --portal-accent-hover: #a4c2ff;
            --portal-page-bg: #0c1220;
            --portal-surface: #151e2f;
            --portal-border: #283449;
            --portal-shadow: 0 12px 30px rgba(0, 0, 0, .2);
        }

        body {
            background: var(--portal-page-bg) !important;
            letter-spacing: .005em;
        }

        a:not(.btn):not(.navbar-brand) {
            color: var(--portal-accent);
        }

        a:not(.btn):not(.navbar-brand):hover {
            color: var(--portal-accent-hover);
        }

        .portal-navbar {
            background: var(--portal-surface);
            border-bottom: 1px solid var(--portal-border);
        }

        .portal-navbar .navbar-brand {
            color: var(--bs-emphasis-color);
            letter-spacing: -.025em;
        }

        .portal-navbar .nav-link {
            color: var(--bs-secondary-color);
            font-weight: 500;
        }

        .portal-navbar .nav-link:hover,
        .portal-navbar .nav-link:focus {
            color: var(--portal-accent);
        }

        .portal-navbar .dropdown-menu {
            border-color: var(--portal-border);
            border-radius: .8rem;
            box-shadow: var(--portal-shadow);
        }

        .portal-navbar .navbar-toggler {
            border-color: var(--portal-border);
        }

        main {
            padding-bottom: 2rem;
        }

        .card {
            --bs-card-border-color: var(--portal-border);
            border-radius: 1rem;
            box-shadow: var(--portal-shadow);
        }

        .card-header {
            border-bottom-color: var(--portal-border);
        }

        .form-control,
        .form-select,
        .input-group-text {
            border-color: var(--portal-border);
            border-radius: .7rem;
        }

        .form-control,
        .form-select {
            background-color: var(--portal-surface);
        }

        .input-group > .form-control,
        .input-group > .form-select,
        .input-group > .input-group-text {
            border-radius: 0;
        }

        .input-group > :first-child {
            border-radius: .7rem 0 0 .7rem;
        }

        .input-group > :last-child {
            border-radius: 0 .7rem .7rem 0;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--portal-accent);
            box-shadow: 0 0 0 .2rem color-mix(in srgb, var(--portal-accent) 20%, transparent);
        }

        .btn {
            border-radius: .7rem;
            font-weight: 600;
            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible {
            outline: 3px solid color-mix(in srgb, var(--portal-accent) 55%, transparent);
            outline-offset: 2px;
        }

        .table {
            --bs-table-border-color: var(--portal-border);
        }

        .table thead th {
            color: var(--bs-secondary-color);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .045em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .alert {
            border-radius: .85rem;
        }

        .portal-footer {
            background: var(--portal-surface);
            border-top: 1px solid var(--portal-border);
            color: var(--bs-secondary-color);
        }

        .dashboard-hero {
            background: linear-gradient(120deg, #173b80, #2563eb 58%, #4f8df7);
            border: 0;
            border-radius: 1.25rem;
            box-shadow: 0 16px 36px rgba(37, 99, 235, .2);
        }

        [data-bs-theme="dark"] .dashboard-hero {
            background: linear-gradient(120deg, #172b50, #1d3f78 58%, #285a9b);
        }

        .dashboard-section-title {
            letter-spacing: -.025em;
        }

        .dashboard-module-card {
            transition: transform .18s ease, border-color .18s ease;
        }

        .dashboard-module-card:hover {
            border-color: color-mix(in srgb, var(--portal-accent) 45%, var(--portal-border));
            transform: translateY(-3px);
        }

        .dashboard-chart-card .card-body {
            min-height: 18rem;
        }

        .dashboard-chart-card canvas {
            max-height: 16rem;
        }

        @media (max-width: 991.98px) {
            .portal-navbar .navbar-nav {
                align-items: stretch !important;
                gap: .25rem;
                padding-top: .75rem;
            }

            .portal-navbar .navbar-nav .nav-item {
                margin-right: 0 !important;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body class="bg-body text-body d-flex flex-column min-vh-100">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg portal-navbar sticky-top">
        <div class="container-fluid">
           <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                @if(config('branding.logo_url'))
                    <img src="{{ config('branding.logo_url') }}" alt="" style="height: 38px; width: auto;">
                @endif
                <span>{{ config('app.name') }}</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    
                    <!-- Theme Toggle Button -->
                    <li class="nav-item me-3">
                        <button id="themeToggleBtn" class="btn btn-outline-secondary btn-sm" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                            <i class="fas fa-sun" id="themeIcon"></i>
                        </button>
                    </li>

                    @auth
                        <!-- Profile Picture & Username Dropdown / Display -->
                        <li class="nav-item dropdown me-3">
                            <a id="navbarDropdown" class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                @if(!empty(Auth::user()->profile_picture) && Storage::disk('public')->exists(Auth::user()->profile_picture))
                                    <img src="{{ asset('storage/' . Auth::user()->profile_picture) }}" 
                                         alt="Avatar" 
                                         class="rounded-circle me-2" 
                                         style="width: 32px; height: 32px; object-fit: cover;">
                                @else
                                    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? Auth::user()->username) }}&size=32" 
                                         alt="Avatar" 
                                         class="rounded-circle me-2" 
                                         style="width: 32px; height: 32px; object-fit: cover;">
                                @endif
                                
                                <span>{{ Auth::user()->username }} <small class="text-muted">({{ ucfirst(Auth::user()->role) }})</small></span>
                            </a>

                            <div class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="navbarDropdown">
                                <a class="dropdown-item" href="{{ route('dashboard') }}">
                                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                                </a>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="fas fa-user-edit me-2"></i> Profile
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>
                            </div>
                        </li>

                        @if(Auth::user()->role === 'admin')
                            <li class="nav-item me-3">
                                <a class="nav-link" href="{{ route('admin.logs.errors') }}">Error Logs</a>
                            </li>
                            <li class="nav-item me-3">
                                <a class="nav-link" href="{{ route('admin.settings.index') }}">System Settings</a>
                            </li>
                        @endif

                        <!-- Logout Form -->
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    @else
                        <li class="nav-item me-2">
                            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">Login</a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Register</a>
                        </li>
                    @endauth

                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="portal-footer text-center py-3 mt-auto small">
        <p class="mb-0">&copy; {{ date('Y') }} {{ config('app.name') }} (Marikina Campus). All rights reserved.</p>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Theme Toggle & bfcache Buster Script -->
    <script>
        function applyTheme(theme) {
            const htmlEl = document.documentElement;
            const themeIcon = document.getElementById('themeIcon');
            const themeButton = document.getElementById('themeToggleBtn');
            const nextTheme = theme === 'dark' ? 'light' : 'dark';

            htmlEl.setAttribute('data-bs-theme', theme);
            localStorage.setItem('ieti_theme', theme);

            if (themeIcon) {
                themeIcon.classList.toggle('fa-sun', theme === 'light');
                themeIcon.classList.toggle('fa-moon', theme === 'dark');
            }

            if (themeButton) {
                themeButton.setAttribute('aria-label', `Switch to ${nextTheme} mode`);
                themeButton.setAttribute('aria-pressed', String(theme === 'dark'));
                themeButton.setAttribute('title', `Switch to ${nextTheme} mode`);
            }
        }

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            applyTheme(currentTheme === 'dark' ? 'light' : 'dark');
        }

        applyTheme(document.documentElement.getAttribute('data-bs-theme') || 'light');

        // Defeat Browser Back-Forward Cache (bfcache) to prevent viewing pages post-logout
        window.addEventListener('pageshow', function (event) {
            if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
                window.location.reload();
            }
        });

        document.addEventListener('click', function (event) {
            const toggle = event.target.closest('[data-password-toggle]');
            if (!toggle) {
                return;
            }

            const passwordInput = document.getElementById(toggle.dataset.passwordToggle);
            if (!passwordInput) {
                return;
            }

            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('title', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', String(showPassword));

            const icon = toggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !showPassword);
                icon.classList.toggle('fa-eye-slash', showPassword);
            }
        });
    </script>
</body>
</html>