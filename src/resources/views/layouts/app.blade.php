<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="LMS Portal - {{ __('lms.auth.welcome_subheading') }}">
    <title>@yield('title', __('lms.dashboard.page_title')) | {{ config('app.name', 'LMS Portal') }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="dashboard-body" style="background-color: #f8fafc; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; min-height: 100vh; display: flex; flex-direction: column;">

    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm sticky-top py-2.5">
        <div class="container-fluid px-3 px-lg-4">
            <!-- Brand Badge -->
            <a class="navbar-brand d-flex align-items-center text-decoration-none" href="{{ Auth::check() ? route('dashboard') : route('ocw.index') }}">
                <span style="font-size: 1.5rem; font-weight: 800; color: #ed1e28; letter-spacing: -0.5px; line-height: 1;">LMS</span>
                <span class="mx-2" style="width: 1.5px; height: 20px; background-color: #cbd5e1; display: inline-block;"></span>
                <div class="d-flex flex-column text-muted lh-1" style="font-size: 0.55rem; font-weight: 700; letter-spacing: 0.8px;">
                    <span>{{ __('lms.portal_subtitle') }}</span>
                    <span class="text-danger" style="color: #ed1e28 !important;">LMS PORTAL</span>
                </div>
            </a>

            @auth
            <ul class="navbar-nav flex-row gap-3 ms-3 ms-lg-4 d-none d-lg-flex">
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('dashboard') ? 'text-danger' : 'text-secondary' }}" href="{{ route('dashboard') }}">{{ __('lms.nav.dashboard') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('matakuliah.*', 'tugas.*', 'forum.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('matakuliah.index') }}">{{ __('lms.nav.courses') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('kalender.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('kalender.index') }}">{{ __('lms.nav.calendar') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('ocw.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('ocw.index') }}">{{ __('lms.nav.ocw') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('notifikasi.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('notifikasi.index') }}">{{ __('lms.nav.notifications') }}</a>
                </li>
                @if(Auth::user()->isAdmin())
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('admin.notifikasi.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('admin.notifikasi.log') }}">{{ __('lms.nav.notification_logs') }}</a>
                </li>
                @endif
            </ul>
            @else
            <ul class="navbar-nav flex-row gap-3 ms-3 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-nowrap {{ request()->routeIs('ocw.*') ? 'text-danger' : 'text-secondary' }}" href="{{ route('ocw.index') }}">{{ __('lms.nav.ocw') }}</a>
                </li>
            </ul>
            @endauth
            <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto flex-shrink-0">
                <div class="btn-group btn-group-sm" role="group" aria-label="Language">
                    <a href="{{ route('locale.switch', 'id') }}" class="btn {{ app()->getLocale() === 'id' ? 'btn-danger' : 'btn-outline-secondary' }} fw-semibold">ID</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-danger' : 'btn-outline-secondary' }} fw-semibold">EN</a>
                </div>
                @auth
                    <!-- Notification Bell Icon + Unread Badge (FR-02) -->
                    <a href="{{ route('notifikasi.index') }}"
                       class="btn btn-light border rounded-circle position-relative d-flex align-items-center justify-content-center flex-shrink-0 {{ request()->routeIs('notifikasi.*') ? 'border-danger text-danger' : 'text-secondary' }}"
                       style="width: 40px; height: 40px;"
                       title="{{ __('lms.nav.notifications') }}"
                       aria-label="{{ __('lms.nav.notifications') }}{{ ($unreadNotifikasiCount ?? 0) > 0 ? ' (' . __('lms.notification.unread_badge', ['count' => $unreadNotifikasiCount]) . ')' : '' }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        @if(($unreadNotifikasiCount ?? 0) > 0)
                            <span id="navbar-unread-badge"
                                  data-unread-count="{{ $unreadNotifikasiCount }}"
                                  class="position-absolute top-0 start-100 translate-middle badge rounded-pill"
                                  style="background-color: #ed1e28; font-size: 0.65rem; min-width: 19px;">
                                {{ $unreadNotifikasiCount > 99 ? '99+' : $unreadNotifikasiCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Role Badge & User Info -->
                    <div class="d-flex align-items-center gap-2 bg-light rounded-pill px-3 py-1.5 border flex-shrink-0">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width: 32px; height: 32px; font-size: 0.85rem; background-color: #ed1e28;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="d-none d-xl-flex flex-column text-start lh-sm">
                            <span class="fw-semibold text-dark text-nowrap" style="font-size: 0.8125rem;">{{ Auth::user()->name }}</span>
                            <span class="text-muted text-nowrap" style="font-size: 0.72rem;">{{ Auth::user()->identifier_label }}: {{ Auth::user()->username }}</span>
                        </div>
                        <span class="badge rounded-pill fw-semibold ms-1 text-nowrap"
                              style="background-color: #fee2e2; color: #ed1e28; font-size: 0.7rem; padding: 0.35em 0.75em;">
                            {{ Auth::user()->role_badge }}
                        </span>
                    </div>

                    <!-- Logout Button Form -->
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.8125rem;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>{{ __('lms.nav.logout') }}</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-danger rounded-pill px-3 py-1.5 fw-semibold">
                        {{ __('lms.nav.login') }}
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="flex-grow-1 {{ View::hasSection('page_hero') ? '' : 'py-4' }}">
        @yield('page_hero')
        <div class="container-fluid px-3 px-lg-4 {{ View::hasSection('page_hero') ? 'pb-4' : '' }}">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('lms.nav.close') }}"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('lms.nav.close') }}"></button>
                </div>
            @endif
            @yield('content')
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-top py-3 text-center text-muted small mt-auto">
        <div class="container-fluid">
            <span>&copy; {{ date('Y') }} {{ __('lms.footer_copy') }}</span>
        </div>
    </footer>

    @yield('modals')
    @stack('scripts')
</body>
</html>
