<x-layouts.app title="{{ $tenant->name }}">
    <div class="mb-6">
        <a href="{{ route('admin.tenants') }}" class="text-primary-600 hover:text-primary-700 text-sm inline-flex items-center mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Daftar Perguruan Tinggi
        </a>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $tenant->name }}</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">Detail informasi perguruan tinggi</p>
            </div>
            @if($tenant->isSuspended())
            <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-red-100 text-red-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                Akun Dinonaktifkan
            </span>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 min-w-0 space-y-6">
            <!-- Tenant Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Informasi Perguruan Tinggi</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100 break-all">{{ $tenant->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Kode PT</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $tenant->institution_code ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Telepon</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $tenant->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Kota</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $tenant->city ?? '-' }}, {{ $tenant->province ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Alamat</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $tenant->address ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Users -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Pengguna ({{ $tenant->users->count() }})</h3>
                <div class="space-y-3">
                    @foreach($tenant->users->take(10) as $user)
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center mr-3">
                                <span class="text-primary-700 font-semibold text-sm">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-200 capitalize">
                            {{ str_replace('_', ' ', $user->role) }}
                        </span>
                    </div>
                    @endforeach
                    @if($tenant->users->count() > 10)
                    <p class="text-sm text-gray-500 dark:text-gray-400 text-center pt-2">... dan {{ $tenant->users->count() - 10 }} pengguna lainnya</p>
                    @endif
                </div>
            </div>

            <!-- Recent Reports -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Aduan Terbaru</h3>
                @if($recentReports->count() > 0)
                <div class="space-y-3">
                    @foreach($recentReports as $report)
                    <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $report->title }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $report->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-gray-500 dark:text-gray-400 text-center py-6">Belum ada aduan</p>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            @php
                $adminUser = $tenant->users->firstWhere('role', 'admin_tenant');
                $isPendingActivation = $adminUser && is_null($adminUser->email_verified_at);
            @endphp
            <!-- Status -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Status Akun</h3>
                @if($tenant->isSuspended())
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-red-100 text-red-700">
                        Dinonaktifkan
                    </span>
                @elseif($isPendingActivation)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-amber-100 text-amber-700">
                        Menunggu Aktivasi Email
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-green-100 text-green-700">
                        Aktif
                    </span>
                @endif

                @if($tenant->isSuspended() && isset($tenant->settings['suspended_at']))
                <div class="mt-4 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                    <p class="text-sm text-red-700 dark:text-red-300">
                        <strong>Dinonaktifkan:</strong> {{ \Carbon\Carbon::parse($tenant->settings['suspended_at'])->format('d/m/Y H:i') }}
                    </p>
                    @if(isset($tenant->settings['suspended_reason']))
                    <p class="text-sm text-red-600 dark:text-red-400 mt-1">{{ $tenant->settings['suspended_reason'] }}</p>
                    @endif
                </div>
                @endif
            </div>

            <!-- Stats -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Statistik</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Total Pengguna</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $tenant->users->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Total Aduan</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $reportsCount }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Terdaftar</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $tenant->created_at->format('d/m/Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Aksi</h3>

                @if($isPendingActivation)
                <form method="POST" action="{{ route('admin.tenant.resend-activation', $tenant) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="w-full btn-secondary flex items-center justify-center">
                        Kirim Ulang Link Aktivasi
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.tenant.manual-activate', $tenant) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="w-full btn-primary flex items-center justify-center">
                        Aktivasi Manual
                    </button>
                </form>
                @endif
                
                @if($tenant->isSuspended())
                <form method="POST" action="{{ route('admin.tenant.toggle-status', $tenant) }}" class="mb-3">
                    @csrf
                    <input type="hidden" name="action" value="activate">
                    <button type="submit" class="w-full btn-primary flex items-center justify-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Aktifkan Kembali
                    </button>
                </form>
                @else
                <button type="button" onclick="showSuspendModal()" class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center mb-3">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                    </svg>
                    Nonaktifkan Perguruan Tinggi
                </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Suspend Modal -->
    <div id="suspend-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Nonaktifkan Perguruan Tinggi</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-4">Perguruan Tinggi ini tidak akan dapat mengakses sistem selama dinonaktifkan.</p>
            
            <form method="POST" action="{{ route('admin.tenant.toggle-status', $tenant) }}">
                @csrf
                <input type="hidden" name="action" value="suspend">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alasan (opsional)</label>
                    <textarea name="reason" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100" placeholder="Masukkan alasan penonaktifan..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="hideSuspendModal()" class="flex-1 btn-secondary">Batal</button>
                    <button type="submit" class="flex-1 bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">Nonaktifkan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showSuspendModal() {
            document.getElementById('suspend-modal').classList.remove('hidden');
        }
        function hideSuspendModal() {
            document.getElementById('suspend-modal').classList.add('hidden');
        }
        // Close modal when clicking outside
        document.getElementById('suspend-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideSuspendModal();
            }
        });
    </script>
</x-layouts.app>
