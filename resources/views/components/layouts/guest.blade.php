<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Login' }} - ADUSA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .auth-panel {
            background-color: #00296b;
            background-image: radial-gradient(circle at 85% 15%, rgba(253, 197, 0, 0.14) 0%, transparent 45%);
            position: relative;
            overflow: hidden;
        }
    </style>
</head>
<body class="antialiased bg-gray-50 min-h-screen">
    <div class="min-h-screen flex">
        <!-- Left Side - Brand Panel -->
        <div class="hidden lg:flex lg:w-1/2 auth-panel relative border-r border-primary-800/40">
            <div class="absolute inset-0 flex flex-col justify-center items-center p-12 text-white">
                <!-- Logo -->
                <div class="absolute top-8 left-8 flex items-center">
                    <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-10">
                </div>
                
                <!-- Main Text -->
                <div class="text-center">
                    <h1 class="text-5xl lg:text-6xl font-extrabold leading-tight mb-6">
                        Selamat<br>Datang.
                    </h1>
                    <p class="text-lg text-white/80 max-w-md">
                        Sistem manajemen aduan digital untuk perguruan tinggi modern Indonesia.
                    </p>
                </div>

                <!-- Bottom decoration -->
                <div class="absolute bottom-8 left-8 right-8">
                    <div class="flex items-center justify-between text-white/60 text-sm">
                        <span>© {{ date('Y') }} ADUSA</span>
                        <a href="/" class="hover:text-white transition-colors flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 lg:p-12 bg-white">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="lg:hidden flex items-center justify-center mb-8">
                    <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-10">
                </div>

                {{ $slot }}

                <!-- Mobile Back Link -->
                <div class="lg:hidden mt-8 text-center">
                    <a href="/" class="text-gray-500 hover:text-gray-700 text-sm inline-flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
