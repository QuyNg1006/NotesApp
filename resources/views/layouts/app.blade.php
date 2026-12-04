
<!DOCTYPE html>
<html lang="en" data-bs-theme="{{ auth()->user()->theme ?? 'light' }}" data-note-font="{{ auth()->user()->note_font_size ?? 'medium' }}" data-note-color="{{ auth()->user()->note_color ?? 'default' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="notes-user" content="{{ auth()->id() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    @if(config('broadcasting.default') === 'reverb')
    <meta name="notes-reverb" content="{{ json_encode(config('broadcasting.connections.reverb.options') + ['key'=>config('broadcasting.connections.reverb.key'),'sameOrigin'=>config('broadcasting.browser_same_origin')]) }}">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') - NotesApp</title>

    <script src="{{ asset('quy-preferences.js') }}" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <div class="app-wrapper">

        <!-- Desktop Sidebar -->
        <aside class="sidebar d-none d-lg-flex">
            @include('partials.sidebar')
        </aside>

        <!-- Main Content Area -->
        <div class="main-area">

            <!-- Top Navbar -->
            <nav class="top-navbar">

                <div class="d-flex align-items-center gap-3">

                    <!-- Mobile Menu -->
                    <button
                        class="btn btn-light d-lg-none"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#mobileSidebar"
                        aria-label="Open navigation"
                    >
                        ☰
                    </button>

                    <a href="{{ route('dashboard') }}" class="brand-mobile">
                        Notes<span class="brand-highlight">App</span>
                    </a>

                </div>

                <!-- Search -->
                <div class="navbar-search d-none d-md-flex">
                    <span>⌕</span>

                    <input
                        type="search"
                        class="form-control"
                        placeholder="Search your notes..."
                        aria-label="Search notes"
                    >
                </div>

                <!-- User Actions -->
                <div class="navbar-actions">

                    <button
                        class="btn btn-light notification-btn"
                        type="button"
                        aria-label="Notifications"
                    >
                        ♧
                    </button>

                    <!-- User Profile Dropdown -->
                    <div class="dropdown user-profile">

                        <button
                            class="btn border-0 bg-transparent d-flex align-items-center gap-2 p-0"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Account menu"
                        >

                            <div class="avatar overflow-hidden">
    @if (auth()->user()->avatar_path)
        <img
            src="{{ asset('storage/' . auth()->user()->avatar_path) }}"
            alt="Profile Avatar"
            class="w-100 h-100"
            style="object-fit: cover; border-radius: 50%;"
        >
    @else
        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
    @endif
</div>

                            <div class="user-info d-none d-sm-flex">
                                <strong>{{ auth()->user()->name }}</strong>
                                <small>Personal workspace</small>
                            </div>

                        </button>

                        <!-- Dropdown Menu -->
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-3">

                            <!-- User Information -->
                            <li>
                                <span class="dropdown-item-text">
                                    <strong>{{ auth()->user()->name }}</strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ auth()->user()->email }}
                                    </small>
                                </span>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <!-- My Profile -->
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route('profile.edit') }}"
                                >
                                    <i class="bi bi-person me-2"></i>
                                    My Profile
                                </a>
                            </li>

                            <!-- Account Settings -->
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route('profile.edit') }}"
                                >
                                    <i class="bi bi-gear me-2"></i>
                                    Account Settings
                                </a>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <!-- Sign Out -->
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf

                                    <button
                                        type="submit"
                                        class="dropdown-item text-danger"
                                    >
                                        <i class="bi bi-box-arrow-right me-2"></i>
                                        Sign out
                                    </button>
                                </form>
                            </li>

                        </ul>

                    </div>

                </div>

            </nav>

            <!-- Mobile Sidebar -->
            <div
                class="offcanvas offcanvas-start mobile-sidebar"
                tabindex="-1"
                id="mobileSidebar"
                aria-labelledby="mobileSidebarLabel"
            >

                <div class="offcanvas-header">

                    <h5 class="offcanvas-title" id="mobileSidebarLabel">
                        Notes<span class="brand-highlight">App</span>
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="offcanvas"
                        aria-label="Close"
                    ></button>

                </div>

                <div class="offcanvas-body p-0">
                    @include('partials.sidebar')
                </div>

            </div>

            <!-- Page Content -->
            <main class="page-content">
                @if (!auth()->user()->hasVerifiedEmail())
                    <div class="alert alert-warning">Your account is unverified. Check your email to activate it. <form method="POST" action="{{ route('verification.send') }}" class="d-inline">@csrf <button class="btn btn-sm btn-outline-dark">Resend email</button></form></div>
                @endif
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="app-footer">

                <span>
                    © {{ date('Y') }} NotesApp
                </span>

                <span>
                    Keep your ideas organized.
                </span>

            </footer>

        </div>

    </div>

    <script type="module" src="/hung-notes.js"></script>
    @stack('scripts')

</body>
</html>
