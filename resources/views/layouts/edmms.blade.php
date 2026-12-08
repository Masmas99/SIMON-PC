@php
    $user = auth()->user();
    $currentRole = $user?->role_slug ?? 'viewer';
    $activeMenu = $activeMenu ?? '';
    $activeSubmenu = $activeSubmenu ?? '';
    $pageTitle = $pageTitle ?? 'Dashboard';
    $extraStyles = $extraStyles ?? [];
    $extraScripts = $extraScripts ?? [];
    $assetVersion = static function (string $relativePath): string {
        $fullPath = public_path(ltrim($relativePath, '/'));
        return is_file($fullPath) ? (string) filemtime($fullPath) : (string) config('simonpc.version');
    };
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} - {{ config('simonpc.short_name') }}</title>
    <meta name="description" content="{{ config('simonpc.app_name') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('simonpc.short_name') }}">
    <meta property="og:url" content="https://mashudicloud.me/">
    <meta property="og:title" content="{{ $pageTitle }} - {{ config('simonpc.short_name') }}">
    <meta property="og:description" content="{{ config('simonpc.app_name') }}">
    <meta property="og:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }} - {{ config('simonpc.short_name') }}">
    <meta name="twitter:description" content="{{ config('simonpc.app_name') }}">
    <meta name="twitter:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('simonpc.short_name') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/pwa-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/simon-pc-logo.png') }}">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.11/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ $assetVersion('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}?v={{ $assetVersion('assets/css/dashboard.css') }}">
    @foreach ($extraStyles as $style)
        @php $stylePath = 'assets/' . ltrim($style, '/'); @endphp
        <link rel="stylesheet" href="{{ asset($stylePath) }}?v={{ $assetVersion($stylePath) }}">
    @endforeach
</head>

<body>
    <div class="app-wrapper">
        <aside class="sidebar-dark" id="sidebar">
            <div class="sidebar-brand">
                <img src="{{ asset('img/simon-pc-logo.png') }}" alt="{{ config('simonpc.short_name') }}"
                    style="width: 42px; height: 42px; flex-shrink: 0; object-fit: contain; background: #ffffff; border-radius: 14px; padding: 4px; box-shadow: 4px 4px 10px rgba(166, 180, 200, 0.3), -4px -4px 10px #ffffff;">
                <span class="brand-text">{{ config('simonpc.short_name') }}</span>
            </div>

            <nav class="sidebar-nav">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard">
                            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'devices' ? 'active' : '' }}" href="{{ route('devices.index') }}" title="Devices">
                            <i class="bi bi-pc-display-horizontal"></i> <span>Devices</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'monitoring' ? 'active' : '' }}" data-bs-toggle="collapse"
                            href="#menuMonitoring" role="button" title="Monitoring">
                            <i class="bi bi-activity"></i> <span>Monitoring</span> <i class="bi bi-chevron-down ms-auto"></i>
                        </a>
                        <div class="collapse {{ $activeMenu === 'monitoring' ? 'show' : '' }}" id="menuMonitoring">
                            <ul class="nav flex-column submenu">
                                <li><a href="{{ route('monitoring.realtime') }}"
                                        class="{{ $activeSubmenu === 'realtime' ? 'active' : '' }}">Realtime</a></li>
                                <li><a href="{{ route('monitoring.history') }}"
                                        class="{{ $activeSubmenu === 'history' ? 'active' : '' }}">History</a></li>
                                <li><a href="{{ route('monitoring.map') }}"
                                        class="{{ $activeSubmenu === 'map' ? 'active' : '' }}">Lokasi (Map)</a></li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'hardware' ? 'active' : '' }}" href="{{ route('hardware.index') }}" title="Hardware">
                            <i class="bi bi-cpu"></i> <span>Hardware</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'software' ? 'active' : '' }}" href="{{ route('software.index') }}" title="Software Inventory">
                            <i class="bi bi-box-seam"></i> <span>Software Inventory</span>
                        </a>
                    </li>

                    @if (in_array($currentRole, ['super_admin', 'admin'], true))
                        <li class="nav-item">
                            <a class="nav-link {{ $activeMenu === 'commands' ? 'active' : '' }}" href="{{ route('commands.index') }}" title="Commands">
                                <i class="bi bi-terminal"></i> <span>Commands</span>
                            </a>
                        </li>
                    @endif

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'alerts' ? 'active' : '' }}" href="{{ route('alerts.index') }}" title="Alerts">
                            <i class="bi bi-bell"></i> <span>Alerts</span>
                            <span id="sidebarAlertCount" class="badge bg-danger ms-auto d-none">0</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ $activeMenu === 'reports' ? 'active' : '' }}" href="{{ route('reports.index') }}" title="Reports">
                            <i class="bi bi-file-earmark-bar-graph"></i> <span>Reports</span>
                        </a>
                    </li>

                    @if (in_array($currentRole, ['super_admin', 'admin'], true))
                        <li class="nav-section-title">Master Data</li>

                        <li class="nav-item">
                            <a class="nav-link {{ $activeMenu === 'employees' ? 'active' : '' }}" href="{{ route('employees.index') }}" title="Employees">
                                <i class="bi bi-people"></i> <span>Employees</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link {{ $activeMenu === 'divisions' ? 'active' : '' }}" href="{{ route('divisions.index') }}" title="Divisions">
                                <i class="bi bi-diagram-3"></i> <span>Divisions</span>
                            </a>
                        </li>

                        <li class="nav-section-title">Administration</li>

                        @if ($currentRole === 'super_admin')
                            <li class="nav-item">
                                <a class="nav-link {{ $activeMenu === 'users' ? 'active' : '' }}" href="{{ route('users.index') }}" title="User Management">
                                    <i class="bi bi-person-gear"></i> <span>User Management</span>
                                </a>
                            </li>
                        @endif

                        <li class="nav-item">
                            <a class="nav-link {{ $activeMenu === 'settings' ? 'active' : '' }}" href="{{ route('settings.index') }}" title="Settings">
                                <i class="bi bi-gear"></i> <span>Settings</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </nav>
        </aside>

        <div class="app-main">
            <nav class="topbar navbar navbar-expand navbar-light">
                <div class="d-flex align-items-center">
                    <button class="btn btn-icon d-lg-none" id="sidebarMobileToggle" type="button" aria-label="Toggle sidebar">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <button class="btn btn-icon d-none d-lg-inline-flex" id="sidebarDesktopToggle" type="button"
                        aria-label="Collapse sidebar">
                        <i class="bi bi-layout-sidebar fs-5"></i>
                    </button>
                    <h6 class="mb-0 ms-2 page-heading d-none d-md-block">{{ $pageTitle }}</h6>
                </div>

                <div class="ms-auto d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-icon position-relative" type="button" id="notifDropdown"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bell fs-5"></i>
                            <span id="navbarAlertBadge"
                                class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">
                                0
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notif-dropdown" aria-labelledby="notifDropdown">
                            <div class="dropdown-header d-flex justify-content-between align-items-center">
                                <span>Notifikasi Alert</span>
                                <a href="{{ route('alerts.index') }}" class="small">Lihat semua</a>
                            </div>
                            <div id="navbarAlertList">
                                <div class="dropdown-item text-muted small text-center py-3">Memuat...</div>
                            </div>
                        </div>
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-icon d-flex align-items-center gap-2" type="button" id="userDropdown"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-circle">{{ strtoupper(substr($user?->full_name ?? 'U', 0, 1)) }}</span>
                            <span class="d-none d-md-inline text-start">
                                {{ $user?->full_name }}
                                <small class="d-block text-muted">{{ $user?->role_name }}</small>
                            </span>
                            <i class="bi bi-chevron-down small"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end profile-dropdown" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-item" href="{{ route('settings.index') }}">
                                    <i class="bi bi-gear me-2"></i>Pengaturan Akun
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <main class="app-content">
                @yield('content')
            </main>

            <footer class="app-footer">
                <div class="d-flex justify-content-between flex-wrap">
                    <span>&copy; {{ date('Y') }} {{ config('simonpc.app_name') }}. All rights reserved.</span>
                    <span>Version {{ config('simonpc.version') }}</span>
                </div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.11/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.11/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        window.edmmsBaseUrl = '{{ rtrim(url('/'), '/') }}';
        window.edmmsServerUrl = window.edmmsBaseUrl;
        window.edmmsCurrentRole = '{{ $currentRole }}';
        window.agentPythonExe = @json(config('simonpc.agent.python_exe'));
        window.agentScriptPath = @json(config('simonpc.agent.script_path'));
    </script>
    <script src="{{ asset('assets/js/app.js') }}?v={{ $assetVersion('assets/js/app.js') }}"></script>
    <script src="{{ asset('assets/js/pwa.js') }}?v={{ $assetVersion('assets/js/pwa.js') }}"></script>

    @foreach ($extraScripts as $script)
        @php $scriptPath = ltrim($script, '/'); @endphp
        <script src="{{ asset($scriptPath) }}?v={{ $assetVersion($scriptPath) }}"></script>
    @endforeach

    @stack('scripts')
</body>

</html>
