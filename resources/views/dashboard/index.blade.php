<x-layouts.app title="Dashboard">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Dashboard</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">Selamat datang, {{ auth()->user()->name }}!</p>
    </div>

    <!-- Emergency Triage Alert -->
    @php
        $criticalReports = \App\Models\Report::where('urgency', 'critical')
            ->whereIn('status', ['dikirim', 'diproses', 'ditindaklanjuti'])
            ->when(!auth()->user()->isSuperAdmin() && auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']), function($q) {
                return $q->where('tenant_id', auth()->user()->tenant_id);
            })
            ->get();
    @endphp

    @if($criticalReports->count() > 0 && auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']))
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-red-800">
                    PERHATIAN: {{ $criticalReports->count() }} Aduan Urgent Terdeteksi!
                </h3>
                <div class="mt-2 text-sm text-red-700">
                    <p>Sistem AI mendeteksi aduan dengan tingkat urgensi KRITIS (Ancaman nyawa/Kekerasan/Napza). Segera tindak lanjuti.</p>
                </div>
                <div class="mt-4">
                    <div class="-mx-2 -my-1.5 flex">
                        <a href="{{ route('reports.index', ['urgency' => 'critical']) }}" class="px-3 py-2 rounded-md text-sm font-medium text-red-800 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                            Lihat Aduan Kritis
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Pending Approval Alert -->
    @if(isset($pendingUsersCount) && $pendingUsersCount > 0)
    <div class="bg-secondary-50 border-l-4 border-secondary-400 p-4 mb-6 rounded-r-lg">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-secondary-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-secondary-800">
                    Persetujuan Diperlukan: {{ $pendingUsersCount }} Kredensial Baru
                </h3>
                <div class="mt-2 text-sm text-secondary-700">
                    <p>Ada mahasiswa/pengelola baru yang mendaftar dan menunggu persetujuan Anda untuk bisa login.</p>
                </div>
                <div class="mt-4">
                    <div class="-mx-2 -my-1.5 flex">
                        <a href="{{ route('users.index') }}" class="px-3 py-2 rounded-md text-sm font-medium text-secondary-800 hover:bg-secondary-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-secondary-500">
                            Kelola Pengguna
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @php
        $isStaffOrAdmin = auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin();
    @endphp

    @if(!$isStaffOrAdmin)
    <!-- Compact Mobile Dashboard Top (Left: Total/Proses/Selesai, Right: Aksi Cepat) -->
    <div class="grid grid-cols-2 gap-3 mb-5 md:hidden">
        <!-- Left: Ringkasan Status -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-3.5 flex flex-col justify-between">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2">Ringkasan Aduan</p>
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-600 dark:text-gray-300 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-primary-500"></span>
                        Total
                    </span>
                    <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $stats['total_reports'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-600 dark:text-gray-300 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-secondary-500"></span>
                        Proses
                    </span>
                    <span class="text-sm font-bold text-secondary-600">{{ $stats['pending_reports'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-600 dark:text-gray-300 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-green-500"></span>
                        Selesai
                    </span>
                    <span class="text-sm font-bold text-green-600">{{ $stats['completed_reports'] ?? 0 }}</span>
                </div>
            </div>
        </div>

        <!-- Right: Aksi Cepat -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-3.5 flex flex-col justify-between">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2">Aksi Cepat</p>
            <div class="space-y-2">
                <a href="{{ route('reports.create') }}" class="flex items-center gap-2 p-2 bg-primary-500 hover:bg-primary-600 text-white rounded-lg text-xs font-semibold transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="truncate">Buat Aduan</span>
                </a>
                <a href="{{ route('reports.index') }}" class="flex items-center gap-2 p-2 bg-secondary-50 dark:bg-secondary-900/30 hover:bg-secondary-100 text-gray-800 dark:text-gray-100 border border-secondary-200 dark:border-secondary-800 rounded-lg text-xs font-semibold transition-colors">
                    <svg class="w-4 h-4 shrink-0 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span class="truncate">Lihat Aduan</span>
                </a>
            </div>
        </div>
    </div>
    @endif

    <!-- Stats Cards -->
    <div class="{{ $isStaffOrAdmin ? 'grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8' : 'hidden md:grid md:grid-cols-3 gap-6 mb-8' }}">
            <!-- Total Reports -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Aduan</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $stats['total_reports'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                    <span class="text-primary-600 font-medium">+{{ $stats['new_reports'] ?? 0 }}</span> aduan baru
                </p>
            </div>

            <!-- Pending Reports -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Menunggu Proses</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $stats['pending_reports'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">Perlu ditindaklanjuti</p>
            </div>

            <!-- Completed Reports -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Selesai</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $stats['completed_reports'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">Aduan selesai diproses</p>
            </div>

            <!-- Users / Students (Admin Only) -->
            @if(auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin())
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            @if(auth()->user()->isSuperAdmin())
                                Total Perguruan Tinggi
                            @else
                                Total Pengguna
                            @endif
                        </p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $stats['total_users'] ?? 0 }}</p>
                    </div>
                    <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">Terdaftar di sistem</p>
            </div>
            @endif
    </div>

    <!-- Analytics Charts -->
    @if(!empty($reportTrends) && !empty($categoryStats))
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Monthly Trends -->
        <div class="lg:col-span-2 min-w-0 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">Tren Aduan Bulanan</h3>
            <div class="relative h-72 w-full">
                <canvas id="trendsChart"></canvas>
            </div>
        </div>

        <!-- Categories Distribution -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col">
            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">Kategori Terbanyak</h3>
            
            @if(empty($categoryStats))
                <div class="flex-1 flex flex-col items-center justify-center text-center text-gray-500 min-h-[200px]">
                    <svg class="w-12 h-12 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                    </svg>
                    <p>Belum ada data</p>
                </div>
            @else
                <div class="space-y-4 flex-1 overflow-y-auto pr-2 max-h-[300px]">
                    @foreach($categoryStats as $stat)
                    <div class="group">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-primary-600 transition-colors">{{ $stat['label'] }}</span>
                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $stat['count'] }} Aduan ({{ $stat['percentage'] }}%)</span>
                        </div>
                        <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full transition-all duration-500 ease-out 
                                @if($stat['color'] === 'red') bg-red-500
                                @elseif($stat['color'] === 'green') bg-green-500
                                @elseif($stat['color'] === 'blue') bg-primary-500
                                @elseif($stat['color'] === 'orange') bg-orange-500
                                @else bg-gray-500 @endif
                            " style="width: {{ $stat['percentage'] }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    @endif
    
    @if(!empty($reportTrends) && !empty($categoryStats))
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Check if chart element exists
            const trendsChart = document.getElementById('trendsChart');
            if (!trendsChart) return;

            // Dark mode check
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#9CA3AF' : '#4B5563';
            const gridColor = isDark ? '#374151' : '#E5E7EB';

            // Trends Chart
            const trendsCtx = document.getElementById('trendsChart').getContext('2d');
            new Chart(trendsCtx, {
                type: 'line',
                data: {
                    labels: @json($reportTrends['labels']),
                    datasets: [{
                        label: 'Jumlah Aduan',
                        data: @json($reportTrends['data']),
                        borderColor: '#10B981', // Primary color
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#10B981',
                        pointHoverBackgroundColor: '#10B981',
                        pointHoverBorderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: isDark ? '#1F2937' : '#fff',
                            titleColor: isDark ? '#F3F4F6' : '#111827',
                            bodyColor: isDark ? '#D1D5DB' : '#4B5563',
                            borderColor: gridColor,
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: gridColor,
                                borderDash: [5, 5]
                            },
                            ticks: {
                                color: textColor,
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: textColor
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });

            
            /* Categories Chart Removed - Replaced with List View */
        });
    </script>
    @endif


    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Recent Reports -->
        <div class="lg:col-span-2 min-w-0 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="p-4 sm:p-6 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">Aduan Terbaru</h2>
                    <a href="{{ route('reports.index') }}" class="text-sm text-primary-600 hover:text-primary-700 font-medium">Lihat Semua</a>
                </div>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($recentReports ?? [] as $report)
                    <a href="{{ route('reports.show', $report) }}" class="block p-4 sm:p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-medium text-gray-900 dark:text-gray-100 group-hover:text-primary-600 transition-colors">{{ $report->title }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ Str::limit($report->content, 80) }}</p>
                                <div class="flex items-center space-x-4 mt-2">
                                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ $report->created_at->diffForHumans() }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium 
                                        @if($report->status === 'selesai') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($report->status === 'ditindaklanjuti') bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400
                                        @elseif($report->status === 'diproses') bg-secondary-100 text-secondary-700 dark:bg-secondary-900/30 dark:text-secondary-400
                                        @else bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 @endif">
                                        {{ ucfirst($report->status) }}
                                    </span>
                                </div>
                            </div>
                            <svg class="w-5 h-5 text-gray-400 group-hover:text-primary-600 shrink-0 mt-0.5 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-gray-500 dark:text-gray-400">
                        <p>Belum ada aduan</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="{{ $isStaffOrAdmin ? '' : 'hidden md:block ' }}bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Aksi Cepat</h2>
            <div class="space-y-3">
                @if(auth()->user()->hasAnyRole(['mahasiswa', 'staff_tenant']))
                <a href="{{ route('reports.create') }}" class="flex items-center p-3 bg-primary-50 dark:bg-primary-900/30 hover:bg-primary-100 dark:hover:bg-primary-900/50 rounded-lg transition-colors">
                    <div class="w-10 h-10 bg-primary-500 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900 dark:text-gray-100">Buat Aduan Baru</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Kirim aduan baru</p>
                    </div>
                </a>
                @endif

                <a href="{{ route('reports.index') }}" class="flex items-center p-3 bg-secondary-50 dark:bg-secondary-900/30 hover:bg-secondary-100 dark:hover:bg-secondary-900/50 rounded-lg transition-colors">
                    <div class="w-10 h-10 bg-secondary-500 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900 dark:text-gray-100">Lihat Aduan Saya</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Cek status aduan</p>
                    </div>
                </a>

                @if(auth()->user()->isAdminTenant())
                <a href="{{ route('users.create') }}" class="flex items-center p-3 bg-primary-50 dark:bg-primary-900/30 hover:bg-primary-100 dark:hover:bg-primary-900/50 rounded-lg transition-colors">
                    <div class="w-10 h-10 bg-primary-500 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900 dark:text-gray-100">Tambah Pengguna</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Pengelola aduan atau mahasiswa baru</p>
                    </div>
                </a>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
