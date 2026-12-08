<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Login' }} - ADUSA</title>
    <link rel="icon" type="image/png" href="{{ asset('icon-adusa.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- reCAPTCHA v2 Script -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 25%, #2563eb 70%, #1d4ed8 100%);
            position: relative;
            overflow: hidden;
        }

        .gradient-bg::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background:
                radial-gradient(ellipse 40% 60% at 30% 40%, rgba(255, 255, 255, 0.12) 0%, transparent 50%),
                radial-gradient(ellipse 50% 40% at 70% 70%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translate(0, 0) rotate(0deg);
            }

            33% {
                transform: translate(3%, 3%) rotate(2deg);
            }

            66% {
                transform: translate(-2%, 2%) rotate(-1deg);
            }
        }
    </style>
</head>

<body class="antialiased bg-white">
    <div class="flex h-screen overflow-hidden">
        <!-- Left Side - Gradient Background (Fixed) -->
        <div class="hidden md:block md:w-1/2 gradient-bg relative h-screen overflow-hidden">
            <div class="absolute inset-0 flex flex-col justify-center items-center px-8 py-12 text-white">
                <!-- Logo -->
                <div class="absolute top-6 left-6 flex items-center">
                    <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-8">
                </div>

                <!-- Main Text -->
                <div class="text-center">
                    <h1 class="text-4xl lg:text-5xl font-extrabold leading-tight mb-4">
                        Selamat<br>Datang.
                    </h1>
                    <p class="text-base text-white/80 max-w-sm">
                        Sistem manajemen aduan digital untuk perguruan tinggi modern Indonesia.
                    </p>
                </div>

                <!-- Bottom decoration -->
                <div class="absolute bottom-6 left-6 right-6">
                    <div class="flex items-center justify-between text-white/60 text-xs">
                        <span>© {{ date('Y') }} ADUSA</span>
                        <a href="/" class="hover:text-white transition-colors flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Form (Scrollable) -->
        <div class="w-full md:w-1/2 h-screen overflow-y-auto bg-white">
            <div class="min-h-screen flex items-center justify-center px-6 py-12 md:px-12">
                <div class="w-full max-w-sm">
                    <!-- Mobile Logo -->
                    <div class="md:hidden flex items-center justify-center mb-6">
                        <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-8">
                    </div>

                    {{ $slot ?? '' }}
                    @yield('content')

                    <!-- Mobile Back Link -->
                    <div class="md:hidden mt-6 text-center">
                        <a href="/" class="text-gray-400 hover:text-gray-600 text-sm inline-flex items-center">
                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.toast', ['toastTopClass' => 'top-6', 'toastDynamicDuration' => false, 'toastDefaultDuration' => 5000])
</body>

</html>