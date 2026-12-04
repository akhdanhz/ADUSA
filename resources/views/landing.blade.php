<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ADUSA - Sistem manajemen aduan digital untuk perguruan tinggi modern.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ADUSA - Sistem Aduan Mahasiswa Digital</title>
    <link rel="icon" type="image/png" href="{{ asset('icon-adusa.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        html, body {
            overflow-x: clip;
        }

        /* Hide Google Translate top banner */
        body { top: 0 !important; }
        .skiptranslate iframe { display: none !important; }
        .goog-te-banner-frame.skiptranslate { display: none !important; }

        /* Hero Surface */
        .hero-surface {
            background-color: #020617;
            background-image: radial-gradient(ellipse 70% 50% at 50% 0%, rgba(0, 80, 157, 0.32) 0%, transparent 70%);
            position: relative;
        }

        /* Surface Card */
        .glass-card {
            background: rgba(15, 23, 42, 0.78);
            border: 1px solid rgba(148, 163, 184, 0.16);
        }

        /* Primary CTA Button */
        .btn-glow {
            background-color: #00509d;
            transition: background-color 0.2s ease;
        }

        .btn-glow:hover {
            background-color: #003f88;
        }

        /* Bento Grid */
        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 1.5rem;
        }

        .bento-item {
            transition: border-color 0.2s ease;
        }

        .bento-item:hover {
            border-color: rgba(117, 173, 255, 0.35);
        }

        /* Scroll Reveal */
        .reveal {
            opacity: 0;
            transform: translateY(16px);
            transition: opacity 0.45s ease, transform 0.45s ease;
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {
            .reveal {
                opacity: 1;
                transform: none;
                transition: none;
            }
        }
    </style>
</head>

<body class="antialiased bg-slate-950 text-white">
    <div id="google_translate_element" class="hidden"></div>
    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20 relative">
                <!-- Logo -->
                <div class="flex items-center pl-4">
                    <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-11">
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8 absolute left-1/2 transform -translate-x-1/2">
                    <a href="#home" class="text-gray-300 hover:text-white font-medium transition-colors">Home</a>
                    <a href="#features" class="text-gray-300 hover:text-white font-medium transition-colors">Fitur</a>
                    <a href="#faq" class="text-gray-300 hover:text-white font-medium transition-colors">FAQ</a>
                    <a href="#contact" class="text-gray-300 hover:text-white font-medium transition-colors">Kontak</a>
                </div>

                <!-- CTA Buttons -->
                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                        class="border border-white/40 hover:border-white hover:bg-white/10 text-white font-medium transition-all px-5 py-2.5 rounded-xl">Login</a>
                    <a href="/register"
                        class="btn-glow border border-white/40 text-white font-semibold py-2.5 px-6 rounded-xl whitespace-nowrap hover:bg-white/10 transition-all">Daftar
                        Perguruan Tinggi</a>
                </div>

                <!-- Mobile Menu Button & Login -->
                <div class="md:hidden flex items-center space-x-3">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                        class="text-gray-300 hover:text-white font-medium text-sm transition-colors">Login</a>
                    <button id="mobile-menu-btn" class="p-2 rounded-lg hover:bg-white/10">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden glass-card border-t border-white/10">
            <div class="px-4 py-4 space-y-3">
                <a href="#home" class="block text-gray-300 hover:text-white font-medium py-2">Home</a>
                <a href="#features" class="block text-gray-300 hover:text-white font-medium py-2">Fitur</a>
                <a href="#faq" class="block text-gray-300 hover:text-white font-medium py-2">FAQ</a>
                <a href="#contact" class="block text-gray-300 hover:text-white font-medium py-2">Kontak</a>
                <hr class="border-white/10 my-3">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="block text-gray-300 font-medium py-2">Login</a>
                <a href="/register" class="block btn-glow text-center text-white font-semibold py-3 rounded-xl">Daftar
                    Perguruan Tinggi</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-surface min-h-[88vh] flex items-center relative border-b border-slate-800/80">
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-28 lg:py-36">
            <div class="text-center max-w-4xl mx-auto">
                <!-- Headline -->
                <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold tracking-tight leading-tight mb-6 text-white">
                    Kelola Aduan Mahasiswa Secara Terstruktur
                </h1>

                <!-- Subheadline -->
                <p class="text-lg sm:text-xl text-slate-300 mb-10 max-w-2xl mx-auto leading-relaxed">
                    Sistem manajemen aduan digital yang membantu perguruan tinggi memproses, melacak, dan menindaklanjuti aduan mahasiswa dengan alur yang jelas.
                </p>

                <!-- CTAs -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="/register"
                        class="btn-glow text-white font-semibold text-base sm:text-lg py-4 px-8 rounded-xl inline-flex items-center justify-center">
                        Daftar Perguruan Tinggi Baru
                    </a>
                    <a href="/register/join"
                        class="bg-white hover:bg-slate-100 text-primary-700 font-semibold text-base sm:text-lg py-4 px-8 rounded-xl inline-flex items-center justify-center transition-colors">
                        Gabung ke Perguruan Tinggi
                    </a>
                </div>

                <!-- Factual Capabilities -->
                <div class="grid sm:grid-cols-3 gap-6 mt-14 pt-10 border-t border-slate-800 text-left">
                    <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800">
                        <div class="text-sm font-semibold text-white">Multi-Tenant Kampus</div>
                        <div class="text-slate-400 mt-1 text-sm">Data tiap perguruan tinggi terisolasi dengan kode gabung mandiri.</div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800">
                        <div class="text-sm font-semibold text-white">Smart Triage & Eskalasi</div>
                        <div class="text-slate-400 mt-1 text-sm">Klasifikasi kategori, urgensi otomatis, dan eskalasi SLA berkala.</div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800">
                        <div class="text-sm font-semibold text-white">Dokumentasi PDF</div>
                        <div class="text-slate-400 mt-1 text-sm">Riwayat progres 4 tahap dan bukti tindak lanjut siap ekspor PDF.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section - Bento Grid -->
    <section id="features" class="py-24 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Header -->
            <div class="text-center max-w-3xl mx-auto mb-16 reveal">
                <h2 class="text-3xl lg:text-5xl font-bold mb-4 text-white">
                    Semua yang Anda Butuhkan
                </h2>
                <p class="text-lg text-slate-300">
                    Fitur lengkap untuk mengelola aduan mahasiswa dari awal hingga selesai.
                </p>
            </div>

            <!-- Bento Grid -->
            <div class="bento-grid">
                <!-- Main Feature -->
                <div class="bento-item col-span-12 lg:col-span-8 glass-card rounded-2xl p-8 lg:p-10 reveal">
                    <div class="flex flex-col lg:flex-row gap-8 items-center">
                        <div class="flex-1">
                            <div
                                class="w-12 h-12 bg-primary-500/15 text-primary-400 border border-primary-500/25 rounded-xl flex items-center justify-center mb-5">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <h3 class="text-2xl font-bold mb-3 text-white">Dashboard Analitik & Triage</h3>
                            <p class="text-slate-300 text-base mb-5">
                                Pantau aduan masuk, tingkat urgensi, kategori keluhan, dan progres penanganan dari satu panel terpusat.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <span class="px-3 py-1.5 bg-slate-800 rounded-lg text-xs font-medium text-slate-200">Grafik Tren</span>
                                <span class="px-3 py-1.5 bg-slate-800 rounded-lg text-xs font-medium text-slate-200">Export PDF</span>
                                <span class="px-3 py-1.5 bg-slate-800 rounded-lg text-xs font-medium text-slate-200">Filter Multi-Kriteria</span>
                            </div>
                        </div>
                        <div class="flex-1 w-full rounded-xl border border-slate-700/80 bg-slate-950 p-5 space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                <span class="text-xs font-semibold text-slate-300">Alur Status Aduan</span>
                                <span class="text-xs px-2 py-0.5 rounded bg-primary-500/20 text-primary-300 font-medium">Real-time</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                                <div class="p-2 rounded-lg bg-primary-500/20 border border-primary-500/40 text-white font-semibold">1. Dikirim</div>
                                <div class="p-2 rounded-lg bg-primary-500/20 border border-primary-500/40 text-white font-semibold">2. Diproses</div>
                                <div class="p-2 rounded-lg bg-primary-500/20 border border-primary-500/40 text-white font-semibold">3. Tindak Lanjut</div>
                                <div class="p-2 rounded-lg bg-slate-800 border border-slate-700 text-slate-400">4. Selesai</div>
                            </div>
                            <div class="space-y-2 text-xs text-slate-400 pt-1">
                                <div class="flex justify-between"><span>Kategori Terdeteksi</span><span class="text-slate-200 font-medium">Fasilitas</span></div>
                                <div class="flex justify-between"><span>Tingkat Urgensi</span><span class="text-secondary-400 font-medium">High</span></div>
                                <div class="flex justify-between"><span>Lampiran Bukti</span><span class="text-slate-200 font-medium">Terverifikasi</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security -->
                <div class="bento-item col-span-12 lg:col-span-4 glass-card rounded-3xl p-8 reveal">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Keamanan Maksimal</h3>
                    <p class="text-white/70">Enkripsi end-to-end, backup otomatis, dan audit log untuk data yang aman.
                    </p>
                </div>

                <!-- Multi Role -->
                <div class="bento-item col-span-12 sm:col-span-6 lg:col-span-4 glass-card rounded-3xl p-8 reveal">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-2xl flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Multi-Role Access</h3>
                    <p class="text-white/70">Super Admin, Admin Perguruan Tinggi, Pengelola Aduan Institusi, dan Mahasiswa dengan akses yang berbeda.
                    </p>
                </div>

                <!-- Notifications -->
                <div class="bento-item col-span-12 sm:col-span-6 lg:col-span-4 glass-card rounded-3xl p-8 reveal">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-2xl flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Notifikasi Real-time</h3>
                    <p class="text-white/70">Notifikasi in-app, email, dan WhatsApp untuk update status aduan.</p>
                </div>

                <!-- Tracking -->
                <div class="bento-item col-span-12 sm:col-span-6 lg:col-span-4 glass-card rounded-3xl p-8 reveal">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mb-6">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Status Tracking</h3>
                    <p class="text-white/70">Lacak progress setiap aduan dari aduan masuk hingga selesai ditangani.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="py-32 relative">
        <div class="absolute inset-0 bg-gradient-to-b from-transparent via-primary-950/20 to-transparent"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Header -->
            <div class="text-center mb-14 reveal">
                <h2 class="text-3xl lg:text-5xl font-bold mb-4 text-white">
                    Pertanyaan Umum
                </h2>
                <p class="text-lg text-slate-300">
                    Temukan jawaban untuk pertanyaan yang sering diajukan.
                </p>
            </div>

            <!-- FAQ Accordion -->
            <div class="space-y-4 reveal">
                <!-- FAQ Item 1 -->
                <div class="glass-card rounded-2xl overflow-hidden faq-item">
                    <button
                        class="faq-question w-full text-left p-6 flex justify-between items-center hover:bg-white/5 transition-colors">
                        <span class="text-lg font-semibold text-white pr-8">Apakah data mahasiswa aman di ADUSA?</span>
                        <svg class="faq-icon w-6 h-6 text-primary-400 flex-shrink-0 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer hidden">
                        <div class="px-6 pb-6 text-white/70">
                            <p>Ya, keamanan data adalah prioritas utama kami. ADUSA menggunakan enkripsi end-to-end
                                untuk melindungi semua data mahasiswa. Kami juga melakukan backup otomatis setiap hari dan
                                menyimpan audit log lengkap untuk setiap aktivitas. Server kami dilindungi dengan
                                firewall tingkat enterprise dan sertifikat SSL untuk koneksi yang aman.</p>
                        </div>
                    </div>
                </div>


                <!-- FAQ Item 5 -->
                <div class="glass-card rounded-2xl overflow-hidden faq-item">
                    <button
                        class="faq-question w-full text-left p-6 flex justify-between items-center hover:bg-white/5 transition-colors">
                        <span class="text-lg font-semibold text-white pr-8">Bagaimana cara mendaftar dan memulai
                            menggunakan ADUSA?</span>
                        <svg class="faq-icon w-6 h-6 text-primary-400 flex-shrink-0 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer hidden">
                        <div class="px-6 pb-6 text-white/70">
                            <p>Sangat mudah! Klik tombol "Daftar Perguruan Tinggi Baru" jika Anda admin perguruan tinggi yang ingin
                                membuat akun baru. Isi informasi perguruan tinggi dan data admin, lalu Anda langsung bisa
                                mengakses dashboard. Untuk pengelola aduan atau mahasiswa yang ingin bergabung ke perguruan tinggi yang
                                sudah terdaftar, klik "Gabung ke Perguruan Tinggi" dan masukkan Kode PT yang diberikan oleh
                                admin. Proses setup hanya membutuhkan waktu kurang dari 5 menit!</p>
                        </div>
                    </div>
                </div>

                <!-- FAQ Item 6 -->
                <div class="glass-card rounded-2xl overflow-hidden faq-item">
                    <button
                        class="faq-question w-full text-left p-6 flex justify-between items-center hover:bg-white/5 transition-colors">
                        <span class="text-lg font-semibold text-white pr-8">Apakah ada dukungan teknis jika mengalami
                            kendala?</span>
                        <svg class="faq-icon w-6 h-6 text-primary-400 flex-shrink-0 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer hidden">
                        <div class="px-6 pb-6 text-white/70">
                            <p>Tentu! Tim support kami siap membantu Anda melalui berbagai channel: email
                                (support@adusa.systems), WhatsApp (+62 856 240 369 62), dan live chat di dalam aplikasi.
                                Untuk paket Professional dan Enterprise, Anda mendapatkan prioritas support dengan
                                response time lebih cepat. Kami juga menyediakan dokumentasi lengkap dan video tutorial
                                untuk membantu Anda memaksimalkan penggunaan ADUSA.</p>
                        </div>
                    </div>
                </div>

                <!-- FAQ Item 7 -->
                <div class="glass-card rounded-2xl overflow-hidden faq-item">
                    <button
                        class="faq-question w-full text-left p-6 flex justify-between items-center hover:bg-white/5 transition-colors">
                        <span class="text-lg font-semibold text-white pr-8">Berapa lama waktu yang dibutuhkan untuk
                            setup dan implementasi?</span>
                        <svg class="faq-icon w-6 h-6 text-primary-400 flex-shrink-0 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer hidden">
                        <div class="px-6 pb-6 text-white/70">
                            <p>ADUSA dirancang untuk langsung bisa digunakan (plug-and-play). Setelah mendaftar, Anda
                                bisa langsung mulai menggunakan sistem dalam hitungan menit. Untuk setup lengkap
                                termasuk import data mahasiswa dan dosen, biasanya membutuhkan waktu 1-2 hari kerja. Tim kami
                                akan membantu proses onboarding dan memberikan training dasar kepada admin dan pengguna
                                utama agar bisa langsung produktif.</p>
                        </div>
                    </div>
                </div>

            <!-- CTA after FAQ -->
            <div class="text-center mt-12 reveal">
                <p class="text-white/70 mb-6">Masih ada pertanyaan lain?</p>
                <a href="#contact"
                    class="inline-flex items-center gap-2 btn-glow text-white font-semibold py-3 px-8 rounded-xl">
                    Hubungi Kami
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-32 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                <!-- Contact Info -->
                <div class="reveal">
                    <h2 class="text-3xl lg:text-5xl font-bold mb-4 text-white">
                        Ada Pertanyaan?
                    </h2>
                    <p class="text-lg text-slate-300 mb-10">
                        Tim kami siap membantu Anda. Kirim pesan dan kami akan merespons secepatnya.
                    </p>

                    <div class="space-y-6">
                        <a href="https://wa.me/6285624036962" target="_blank"
                            class="flex items-center p-5 glass-card rounded-2xl hover:bg-white/5 transition-colors group">
                            <div
                                class="w-14 h-14 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mr-5">
                                <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-white font-semibold">WhatsApp</p>
                                <p class="text-white/70">+6285624036962</p>
                            </div>
                            <svg class="w-5 h-5 text-gray-500 ml-auto group-hover:text-white group-hover:translate-x-1 transition-all"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>

                        <a href="mailto:support@adusa.systems"
                            class="flex items-center p-5 glass-card rounded-2xl hover:bg-white/5 transition-colors group">
                            <div
                                class="w-14 h-14 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mr-5">
                                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2-2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-white font-semibold">Email</p>
                                <p class="text-white/70">support@adusa.systems</p>
                            </div>
                            <svg class="w-5 h-5 text-gray-500 ml-auto group-hover:text-white group-hover:translate-x-1 transition-all"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="glass-card rounded-3xl p-8 lg:p-10 reveal">
                    <h3 class="text-2xl font-bold mb-6">Kirim Pesan</h3>
                    <div id="form-message" class="hidden p-4 rounded-xl text-sm mb-6"></div>
                    <form id="contact-form" class="space-y-6">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Nama <span
                                        class="text-red-400">*</span></label>
                                <input type="text" name="name" required
                                    class="w-full px-5 py-4 bg-white/5 border border-white/10 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent text-white placeholder-gray-500"
                                    placeholder="Nama lengkap">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Email <span
                                        class="text-red-400">*</span></label>
                                <input type="email" name="email" required
                                    class="w-full px-5 py-4 bg-white/5 border border-white/10 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent text-white placeholder-gray-500"
                                    placeholder="email@kampus.ac.id">
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Nama Perguruan Tinggi</label>
                                <input type="text" name="tenant_name"
                                    class="w-full px-5 py-4 bg-white/5 border border-white/10 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent text-white placeholder-gray-500"
                                    placeholder="Opsional">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">WhatsApp</label>
                                <input type="tel" name="whatsapp"
                                    class="w-full px-5 py-4 bg-white/5 border border-white/10 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent text-white placeholder-gray-500"
                                    placeholder="08xx-xxxx-xxxx">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">Pesan <span
                                    class="text-red-400">*</span></label>
                            <textarea rows="4" name="message" required
                                class="w-full px-5 py-4 bg-white/5 border border-white/10 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent text-white placeholder-gray-500 resize-none"
                                placeholder="Tulis pesan Anda..."></textarea>
                        </div>

                        <button type="submit" id="submit-btn"
                            class="w-full btn-glow text-white font-semibold py-4 rounded-xl">
                            <span id="btn-text">Kirim Pesan</span>
                            <span id="btn-loading" class="hidden">
                                <svg class="animate-spin h-5 w-5 inline mr-2" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                Mengirim...
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-16 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-12 mb-12">
                <!-- Brand -->
                <div class="col-span-2 md:col-span-1">
                    <div class="flex items-center mb-6">
                        <img src="{{ asset('assets/images/logo-adusa.png') }}" alt="ADUSA logo" class="h-10">
                    </div>
                    <p class="text-white/70">ADUSA adalah Sistem Informasi Pengaduan dan Aspirasi Mahasiswa digital untuk perguruan tinggi.</p>
                </div>

                <!-- Links -->
                <div>
                    <h4 class="text-white font-semibold mb-4">Produk</h4>
                    <ul class="space-y-3">
                        <li><a href="#features" class="text-white/70 hover:text-white transition-colors">Fitur</a></li>
                        <li><a href="#faq" class="text-white/70 hover:text-white transition-colors">FAQ</a></li>
                        <li><a href="/register" class="text-white/70 hover:text-white transition-colors">Daftar</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-semibold mb-4">Perusahaan</h4>
                    <ul class="space-y-3">
                        <li><a href="/about" class="text-white/70 hover:text-white transition-colors">Tentang</a></li>
                        <li><a href="#contact" class="text-white/70 hover:text-white transition-colors">Kontak</a></li>
                        <li><a href="/blog" class="text-white/70 hover:text-white transition-colors">Blog</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-semibold mb-4">Legal</h4>
                    <ul class="space-y-3">
                        <li><a href="/privacy" class="text-white/70 hover:text-white transition-colors">Privacy</a></li>
                        <li><a href="/terms" class="text-white/70 hover:text-white transition-colors">Terms</a></li>
                    </ul>
                </div>
            </div>

            <div class="pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-gray-500">Â© {{ date('Y') }} ADUSA. All rights reserved.</p>

                <div class="flex flex-col md:flex-row items-center gap-4">
                    <select id="language-selector" onchange="changeLanguage(this.value)"
                        class="bg-slate-900 border border-white/10 rounded-lg text-sm text-gray-400 focus:ring-primary-500 focus:border-primary-500 p-2 cursor-pointer">
                        <option value="">Bahasa Indonesia</option>
                        <option value="en">English</option>
                        <option value="ja">Japanese (æ—¥æœ¬èªž)</option>
                        <option value="zh-CN">Chinese (ä¸­æ–‡)</option>
                        <option value="de">German (Deutsch)</option>
                        <option value="fr">French (FranÃ§ais)</option>
                        <option value="ar">Arabic (Ø§Ù„Ø¹Ø±Ø¨ÙŠØ©)</option>
                        <option value="ru">Russian (Ð ÑƒÑÑÐºÐ¸Ð¹)</option>
                    </select>
                    <p class="text-gray-500 inline-flex items-center gap-1">AKHDAN HANIF ZUHAIRI </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="back-to-top"
        class="fixed bottom-8 right-8 bg-gradient-to-r from-primary-500 to-primary-500 text-white p-4 rounded-full shadow-lg hover:shadow-xl transition-all duration-300 opacity-0 invisible z-40 hover:scale-110">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
        </svg>
    </button>

    <script>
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
        (function () {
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

        // Mobile menu toggle
        document.getElementById('mobile-menu-btn').addEventListener('click', function () {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        // Scroll reveal
        const revealElements = document.querySelectorAll('.reveal');
        const revealOnScroll = () => {
            revealElements.forEach(el => {
                const elementTop = el.getBoundingClientRect().top;
                const windowHeight = window.innerHeight;
                if (elementTop < windowHeight - 100) {
                    el.classList.add('active');
                }
            });
        };
        window.addEventListener('scroll', revealOnScroll);
        window.addEventListener('load', revealOnScroll);

        // Navbar background on scroll
        window.addEventListener('scroll', function () {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('glass-card');
            } else {
                navbar.classList.remove('glass-card');
            }
        });

        // Contact form
        document.getElementById('contact-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = this;
            const formMessage = document.getElementById('form-message');
            const btnText = document.getElementById('btn-text');
            const btnLoading = document.getElementById('btn-loading');
            const submitBtn = document.getElementById('submit-btn');

            btnText.classList.add('hidden');
            btnLoading.classList.remove('hidden');
            submitBtn.disabled = true;
            formMessage.classList.add('hidden');

            try {
                const formData = new FormData(form);
                const response = await fetch('/contact', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': formData.get('_token'),
                        'Accept': 'application/json',
                    },
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    formMessage.textContent = data.message;
                    formMessage.className = 'p-4 rounded-xl text-sm bg-primary-500/20 text-primary-400 border border-primary-500/30';
                    formMessage.classList.remove('hidden');
                    form.reset();
                } else {
                    formMessage.textContent = data.message || 'Terjadi kesalahan.';
                    formMessage.className = 'p-4 rounded-xl text-sm bg-red-500/20 text-red-400 border border-red-500/30';
                    formMessage.classList.remove('hidden');
                }
            } catch (error) {
                formMessage.textContent = 'Tidak dapat mengirim pesan.';
                formMessage.className = 'p-4 rounded-xl text-sm bg-red-500/20 text-red-400 border border-red-500/30';
                formMessage.classList.remove('hidden');
            } finally {
                btnText.classList.remove('hidden');
                btnLoading.classList.add('hidden');
                submitBtn.disabled = false;
            }
        });

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    document.getElementById('mobile-menu').classList.add('hidden');
                }
            });
        });

        // FAQ Accordion
        document.querySelectorAll('.faq-question').forEach(button => {
            button.addEventListener('click', function () {
                const faqItem = this.closest('.faq-item');
                const answer = faqItem.querySelector('.faq-answer');
                const icon = this.querySelector('.faq-icon');
                const isOpen = !answer.classList.contains('hidden');

                // Close all other FAQs (optional - remove if you want multiple open)
                document.querySelectorAll('.faq-answer').forEach(ans => {
                    if (ans !== answer) {
                        ans.classList.add('hidden');
                        ans.closest('.faq-item').querySelector('.faq-icon').style.transform = 'rotate(0deg)';
                    }
                });

                // Toggle current FAQ
                if (isOpen) {
                    answer.classList.add('hidden');
                    icon.style.transform = 'rotate(0deg)';
                } else {
                    answer.classList.remove('hidden');
                    icon.style.transform = 'rotate(180deg)';
                }
            });
        });

        // Back to Top Button
        const backToTopBtn = document.getElementById('back-to-top');

        window.addEventListener('scroll', function () {
            if (window.scrollY > 300) {
                backToTopBtn.classList.remove('opacity-0', 'invisible');
                backToTopBtn.classList.add('opacity-100', 'visible');
            } else {
                backToTopBtn.classList.add('opacity-0', 'invisible');
                backToTopBtn.classList.remove('opacity-100', 'visible');
            }
        });

        backToTopBtn.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>
</body>

</html>