<!DOCTYPE html>
<html lang="id" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('icon-adusa.png') }}">
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#667eea">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="ADUSA">
    <meta name="description" content="Platform pelaporan digital untuk perguruan tinggi dengan AI-powered sentiment analysis">
    
    <!-- Manifest -->
    <link rel="manifest" href="/manifest.json">
    
    <!-- iOS Icons -->
    <link rel="apple-touch-icon" sizes="180x180" href="/icons/icon-192x192.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/icons/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="144x144" href="/icons/icon-144x144.png">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="/icons/icon-192x192.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/icons/icon-192x192.png">
    
    <title>{{ $title ?? 'Dashboard' }} - ADUSA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
    <script>
        // Initialize theme from localStorage before page renders to prevent flash
        // Default is light mode - only apply dark if explicitly saved
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        // Restore desktop mini-sidebar before first paint to prevent expand-then-collapse flash
        if (window.innerWidth >= 1024 && localStorage.getItem('sidebar_collapsed') === '1') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    <style>
        /* Hide Google Translate top banner */
        body { top: 0 !important; }
        .skiptranslate iframe { display: none !important; }
        .goog-te-banner-frame.skiptranslate { display: none !important; }
        
        /* Custom Scrollbar for Sidebar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #374151; /* gray-700 */
            border-radius: 20px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #4b5563; /* gray-600 */
        }
        
        /* Notification Widget Desktop Fix */
        @media (min-width: 640px) {
            #notification-menu {
                position: absolute !important;
                top: 100% !important;
                right: 0 !important;
                left: auto !important;
                width: 24rem !important; /* 384px */
                margin-top: 0.5rem !important;
            }
        }

        /* Desktop Mini-Sidebar (Icon-only Collapse) */
        @media (min-width: 1024px) {
            #sidebar {
                overflow: hidden;
                transition: width 0.2s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s ease-in-out !important;
            }
            #main-content {
                transition: margin-left 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            }
            html.sidebar-collapsed #sidebar {
                width: 5rem !important;
            }
            html.sidebar-collapsed #main-content {
                margin-left: 5rem !important;
            }
            html.sidebar-collapsed #sidebar .sidebar-logo-wrap {
                padding-left: 0 !important;
                padding-right: 0 !important;
                justify-content: center !important;
            }
            html.sidebar-collapsed #sidebar .sidebar-logo-full {
                display: none !important;
            }
            html.sidebar-collapsed #sidebar .sidebar-logo-icon {
                display: block !important;
            }
            html.sidebar-collapsed #sidebar nav {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
            html.sidebar-collapsed #sidebar nav a {
                justify-content: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }
            html.sidebar-collapsed #sidebar nav a svg {
                margin-right: 0 !important;
            }
            html.sidebar-collapsed #sidebar .sidebar-label,
            html.sidebar-collapsed #sidebar .sidebar-section-title,
            html.sidebar-collapsed #sidebar .sidebar-badge {
                display: none !important;
            }
        }
    </style>
</head>
<body class="antialiased bg-gray-100 overflow-x-hidden" data-user-role="{{ auth()->user()->role }}">
    <div id="google_translate_element" class="hidden"></div>
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-900 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col">
            <!-- Logo -->
            <div class="sidebar-logo-wrap h-16 flex items-center px-6 border-b border-gray-800 flex-shrink-0">
                <a href="/" class="flex items-center" title="ADUSA">
                    <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-9 sidebar-logo-full">
                    <img src="{{ asset('icon-adusa.png') }}" alt="ADUSA" class="h-9 w-9 object-contain sidebar-logo-icon hidden">
                </a>
            </div>


            <!-- Navigation -->
            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto custom-scrollbar">
                <div class="space-y-1">
                    <!-- Dashboard - Always accessible -->
                    <a href="{{ route('dashboard') }}" title="Dashboard" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('dashboard*') ? 'bg-gray-800 text-white' : '' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span class="sidebar-label truncate">Dashboard</span>
                    </a>

                    <!-- Reports -->
                    <a href="{{ route('reports.index') }}" title="Aduan" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('reports*') ? 'bg-gray-800 text-white' : '' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="sidebar-label truncate">Aduan</span>
                    </a>

                    @if(auth()->user()->hasAnyRole(['admin_tenant']))
                    <!-- User Management -->
                    <a href="{{ route('users.index') }}" title="Kelola Pengguna" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('users*') ? 'bg-gray-800 text-white' : '' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <span class="sidebar-label truncate">Kelola Pengguna</span>
                    </a>
                    @endif

                    @if(auth()->user()->hasAnyRole(['admin_tenant']))
                    <!-- Analytics -->
                    <a href="{{ route('analytics.index') }}" title="Analitik" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                        <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span class="sidebar-label truncate">Analitik</span>
                    </a>
                    @endif

                    @if(auth()->user()->isSuperAdmin())
                    <!-- Super Admin Menu -->
                    <div class="pt-4 mt-4 border-t border-gray-800">
                        <p class="sidebar-section-title px-4 text-xs font-semibold text-gray-400 mb-2">Admin Sistem</p>
                        
                        <a href="{{ route('admin.analytics') }}" title="Analytics Platform" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span class="sidebar-label truncate">Analytics Platform</span>
                        </a>

                        <a href="{{ route('admin.tenants') }}" title="Semua Perguruan Tinggi" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="sidebar-label truncate">Semua Perguruan Tinggi</span>
                        </a>

                        <a href="{{ route('admin.messages') }}" title="Pesan Masuk" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span class="sidebar-label truncate">Pesan Masuk</span>
                            @php
                                $unreadMsgCount = \App\Models\ContactMessage::where('status', 'unread')->count();
                            @endphp
                            @if($unreadMsgCount > 0)
                                <span class="sidebar-badge ml-auto bg-red-500 text-white text-xs rounded-full px-2 py-0.5">{{ $unreadMsgCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.audit-logs') }}" title="Audit Log" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span class="sidebar-label truncate">Audit Log</span>
                        </a>

                        <a href="{{ route('admin.backup') }}" title="Backup & Keamanan" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                            </svg>
                            <span class="sidebar-label truncate">Backup & Keamanan</span>
                        </a>

                        <a href="{{ route('admin.developer') }}" title="Developer Mode" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('admin.developer*') ? 'bg-gray-800 text-white' : '' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                            </svg>
                            <span class="sidebar-label truncate">Developer Mode</span>
                            @if(\App\Services\DeveloperModeService::isEnabled())
                                <span class="sidebar-badge ml-auto w-2 h-2 rounded-full bg-green-400"></span>
                            @endif
                        </a>
                    </div>
                    @endif

                    @if(auth()->user()->isAdminTenant())
                    <!-- Perguruan Tinggi Admin Menu -->
                    <div class="pt-4 mt-4 border-t border-gray-800">
                        <p class="sidebar-section-title px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Pengaturan</p>
                        
                        <a href="{{ route('tenant.profile') }}" title="Profil Perguruan Tinggi" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="sidebar-label truncate">Profil Perguruan Tinggi</span>
                        </a>

                        <a href="{{ route('settings.auto-assignment') }}" title="Auto-Assignment" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('settings.auto-assignment*') ? 'bg-gray-800 text-white' : '' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="sidebar-label truncate">Auto-Assignment</span>
                        </a>

                        <a href="{{ route('contact.support') }}" title="Hubungi Support" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span class="sidebar-label truncate">Hubungi Support</span>
                        </a>
                    </div>
                    @endif

                    @if(auth()->user()->hasAnyRole(['admin_tenant']))
                    <!-- Audit Logs (Admin & Manajemen) -->
                    <div class="pt-4 mt-4 border-t border-gray-800">
                        <a href="{{ route('audit.index') }}" title="Audit Trail" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('audit.*') ? 'bg-gray-800 text-white' : '' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="sidebar-label truncate">Audit Trail</span>
                        </a>
                    </div>
                    @endif
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <div id="main-content" class="flex-1 min-w-0 lg:ml-64 overflow-x-hidden" style="transition: margin-left 0.3s ease-in-out;">
            <!-- Top Header -->
            <header class="sticky top-0 z-40 bg-white border-b border-gray-200 h-16">
                <div class="flex items-center justify-between h-full px-4 lg:px-8">
                    <div class="flex items-center space-x-3">
                        <!-- Sidebar Toggle (Mobile & Desktop) -->
                        <button id="sidebar-toggle" type="button" class="p-2 text-gray-600 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition-colors" title="Buka/Tutup Sidebar" aria-label="Buka/Tutup Sidebar">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <!-- Breadcrumb -->
                        <nav class="hidden sm:flex items-center space-x-2 text-sm">
                            <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700">Dashboard</a>
                            @if(isset($breadcrumbs))
                                @foreach($breadcrumbs as $crumb)
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                    @if($loop->last)
                                        <span class="text-gray-900 font-medium">{{ $crumb['label'] }}</span>
                                    @else
                                        <a href="{{ $crumb['url'] }}" class="text-gray-500 hover:text-gray-700">{{ $crumb['label'] }}</a>
                                    @endif
                                @endforeach
                            @endif
                        </nav>
                    </div>

                    <!-- Right Side -->
                    <div class="flex items-center space-x-4">
                        <!-- Dark Mode Toggle -->
                        <button onclick="toggleTheme()" id="theme-toggle" class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" title="Toggle Dark Mode">
                            <!-- Sun Icon (shown in dark mode) -->
                            <svg id="theme-sun" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <!-- Moon Icon (shown in light mode) -->
                            <svg id="theme-moon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                            </svg>
                        </button>

                        <!-- Notifications -->
                        <div class="relative" id="notification-wrapper">
                            <button onclick="toggleNotifications()" class="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                @php
                                    $unreadCount = \App\Models\Notification::where('user_id', auth()->id())->whereNull('read_at')->count();
                                @endphp
                                @if($unreadCount > 0)
                                <span class="absolute top-1 right-1 min-w-[18px] h-[18px] flex items-center justify-center text-xs font-bold text-white bg-danger-500 rounded-full px-1">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                                @endif
                            </button>
                            
                            <!-- Notification Dropdown -->
                            <div id="notification-menu" class="hidden fixed left-4 right-4 top-16 bg-white rounded-lg shadow-lg border border-gray-100 overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                                    <h3 class="font-semibold text-gray-900">Notifikasi</h3>
                                    @if($unreadCount > 0)
                                    <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-primary-600 hover:text-primary-700">Tandai semua dibaca</button>
                                    </form>
                                    @endif
                                </div>
                                <div class="max-h-80 overflow-y-auto">
                                    @php
                                        $notifications = \App\Models\Notification::where('user_id', auth()->id())
                                            ->orderByDesc('created_at')
                                            ->take(5)
                                            ->get();
                                    @endphp
                                    @forelse($notifications as $notification)
                                    <a href="{{ $notification->data['report_id'] ?? null ? route('reports.show', $notification->data['report_id']) : '#' }}" 
                                       class="block px-4 py-3 hover:bg-gray-50 {{ $notification->isRead() ? '' : 'bg-primary-50' }}">
                                        <div class="flex items-start">
                                            <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center mr-3 flex-shrink-0">
                                                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $notification->icon }}"/>
                                                </svg>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-gray-900">{{ $notification->title }}</p>
                                                <p class="text-xs text-gray-500 truncate">{{ $notification->message }}</p>
                                                <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                            </div>
                                        </div>
                                    </a>
                                    @empty
                                    <div class="px-4 py-8 text-center text-gray-500">
                                        <svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                        </svg>
                                        <p class="text-sm">Tidak ada notifikasi</p>
                                    </div>
                                    @endforelse
                                </div>
                                <a href="{{ route('notifications.index') }}" class="block px-4 py-3 text-center text-sm text-primary-600 hover:bg-gray-50 border-t border-gray-100">
                                    Lihat Semua Notifikasi
                                </a>
                            </div>
                        </div>

                        <!-- User Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button onclick="toggleUserMenu()" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-100">
                                <div class="w-8 h-8 rounded-full overflow-hidden shrink-0">
                                    <img src="{{ auth()->user()->avatar_url }}" 
                                         alt="{{ auth()->user()->name }}" 
                                         class="w-full h-full object-cover"
                                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&color=7F9CF5&background=EBF4FF'">
                                </div>
                                <div class="hidden md:block text-left">
                                    <p class="text-sm font-medium text-gray-900">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-gray-500">{{ auth()->user()->getRoleDisplayName() }}</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <!-- Dropdown Menu -->
                            <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-100 dark:border-gray-700 py-1 z-50">
                                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
                                </div>
                                
                                <a href="{{ route('profile.show') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <svg class="w-4 h-4 mr-3 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    Profil Saya
                                </a>
                                
                                <a href="{{ route('settings') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <svg class="w-4 h-4 mr-3 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    Pengaturan
                                </a>
                                
                                @if(auth()->user()->isAdminTenant())
                                <a href="{{ route('tenant.profile') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <svg class="w-4 h-4 mr-3 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    Profil Perguruan Tinggi
                                </a>
                                @endif
                                
                                <hr class="my-1 border-gray-100 dark:border-gray-700">
                                
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex items-center w-full text-left px-4 py-2 text-sm text-danger-600 dark:text-danger-400 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                        </svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-4 lg:p-8 min-w-0 w-full">
                @include('partials.toast', ['toastTopClass' => 'top-20', 'toastDynamicDuration' => true])

                @if(isset($slot))
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden" onclick="closeSidebar()"></div>

    <script>
        // Sidebar toggle (Desktop & Mobile)
        document.getElementById('sidebar-toggle')?.addEventListener('click', function() {
            if (window.innerWidth >= 1024) {
                const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebar_collapsed', collapsed ? '1' : '0');
            } else {
                document.getElementById('sidebar').classList.toggle('-translate-x-full');
                document.getElementById('sidebar-overlay').classList.toggle('hidden');
            }
        });

        function closeSidebar() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        }

        // User menu toggle
        function toggleUserMenu() {
            document.getElementById('user-menu').classList.toggle('hidden');
            document.getElementById('notification-menu')?.classList.add('hidden');
        }

        // Notification menu toggle
        function toggleNotifications() {
            document.getElementById('notification-menu').classList.toggle('hidden');
            document.getElementById('user-menu')?.classList.add('hidden');
        }

        // Dark mode toggle
        function toggleTheme() {
            const html = document.documentElement;
            const isDark = html.classList.toggle('dark');
            
            // Save preference
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            
            // Update icons
            updateThemeIcons(isDark);
        }

        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('theme-sun');
            const moonIcon = document.getElementById('theme-moon');
            
            if (sunIcon && moonIcon) {
                if (isDark) {
                    sunIcon.classList.remove('hidden');
                    moonIcon.classList.add('hidden');
                } else {
                    sunIcon.classList.add('hidden');
                    moonIcon.classList.remove('hidden');
                }
            }
        }

        // Update icons on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateThemeIcons(document.documentElement.classList.contains('dark'));
        });

        // Close menus on outside click
        document.addEventListener('click', function(e) {
            const userMenu = document.getElementById('user-menu');
            const notifMenu = document.getElementById('notification-menu');
            const notifWrapper = document.getElementById('notification-wrapper');
            
            // Close user menu if click outside
            if (userMenu && !userMenu.contains(e.target) && !e.target.closest('[onclick*="toggleUserMenu"]')) {
                userMenu.classList.add('hidden');
            }
            
            // Close notification menu if click outside
            if (notifMenu && notifWrapper && !notifWrapper.contains(e.target)) {
                notifMenu.classList.add('hidden');
            }
        });

        /* Multi-Language Dropdown Logic */
        function changeLanguage(langCode) {
            if (!langCode) {
                // Revert to original (Indonesian) -> clear cookies
                document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=" + window.location.hostname;
                window.location.reload();
            } else {
                // Set Google Translate cookie: /source/target
                document.cookie = `googtrans=/id/${langCode}; path=/`;
                window.location.reload();
            }
        }

        function getCookie(name) {
            const value = `; ${document.cookie}`;
            const parts = value.split(`; ${name}=`);
            if (parts.length === 2) return parts.pop().split(';').shift();
        }

        function updateActiveLanguage() {
            const selector = document.getElementById('language-selector');
            if (selector) {
                const currentCookie = getCookie('googtrans'); // e.g., "/id/en" or "/id/ja"
                if (currentCookie) {
                    const code = currentCookie.split('/')[2]; // get "en" from "/id/en"
                    if (code) selector.value = code;
                }
            }
        }

        // Initialize Google Translate
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'id',
                includedLanguages: 'en,ja,zh-CN,ms,de,fr,ar,ru',
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                autoDisplay: false
            }, 'google_translate_element');
        }

        // Load Google Translate Script
        (function() {
            var googleTranslateScript = document.createElement('script');
            googleTranslateScript.type = 'text/javascript';
            googleTranslateScript.async = true;
            googleTranslateScript.src = '//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
            (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(googleTranslateScript);
        })();

        // Update selector on load
        document.addEventListener('DOMContentLoaded', () => {
            updateActiveLanguage();
        });

        // Show flash messages as toasts on page load
        document.addEventListener('DOMContentLoaded', function() {
            @if(session('success'))
                showToast("{{ session('success') }}", 'success');
            @endif

            @if(session('error'))
                showToast("{{ session('error') }}", 'error');
            @endif

            @if(session('info'))
                showToast("{{ session('info') }}", 'info');
            @endif
        });

        // Real-time Notification Polling
        let lastNotificationCount = {{ $unreadCount ?? 0 }};
        const notificationSound = new Audio('data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YU5vT2//');

        function playNotificationSound() {
            try {
                // Simple beep sound
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.value = 800;
                oscillator.type = 'sine';
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            } catch (e) {
                console.log('Audio notification not supported');
            }
        }

        function pollNotifications() {
            fetch('{{ route("notifications.index") }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('#notification-wrapper .absolute');
                const newCount = data.unread_count;
                
                // Update badge
                if (newCount > 0) {
                    if (badge) {
                        badge.textContent = newCount > 9 ? '9+' : newCount;
                        badge.classList.remove('hidden');
                    } else {
                        // Create badge if doesn't exist
                        const btn = document.querySelector('#notification-wrapper button');
                        if (btn) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'absolute top-1 right-1 min-w-[18px] h-[18px] flex items-center justify-center text-xs font-bold text-white bg-danger-500 rounded-full px-1';
                            newBadge.textContent = newCount > 9 ? '9+' : newCount;
                            btn.appendChild(newBadge);
                        }
                    }
                    
                    // Play sound if new notifications
                    if (newCount > lastNotificationCount) {
                        playNotificationSound();
                        showToast('Ada notifikasi baru!', 'info');
                    }
                } else if (badge) {
                    badge.classList.add('hidden');
                }
                
                lastNotificationCount = newCount;
            })
            .catch(err => console.log('Notification poll error:', err));
        }

        // Poll every 30 seconds
        setInterval(pollNotifications, 30000);
    </script>
    
    @include('partials.chat-widget')
    
    
    @include('partials.chat-widget')
    
    @stack('scripts')
</body>
</html>
