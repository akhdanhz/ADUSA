<x-layouts.app title="Kelola Pengguna">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Kelola Pengguna</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Tambah, edit, atau hapus pengguna perguruan tinggi</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('users.import') }}" class="btn-secondary inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                Import CSV
            </a>
            <a href="{{ route('users.create') }}" class="btn-primary inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Pengguna
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                    class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                    placeholder="Cari nama, username, email, atau NIK/NIM...">
            </div>
            <div class="sm:w-48">
                <select name="role" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <option value="">Semua Peran</option>
                    <option value="admin_tenant" {{ request('role') == 'admin_tenant' ? 'selected' : '' }}>Admin Perguruan Tinggi</option>
                    <option value="staff_tenant" {{ request('role') == 'staff_tenant' ? 'selected' : '' }}>Pengelola Aduan Institusi</option>
                    <option value="mahasiswa" {{ request('role') == 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                </select>
            </div>
            <button type="submit" class="btn-secondary py-2">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                Filter
            </button>
        </form>
    </div>

    <!-- Pending Approvals -->
    @if($pendingUsers->count() > 0)
    <div class="bg-secondary-50 border border-secondary-200 rounded-xl p-6 mb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-secondary-800 flex items-center">
                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Menunggu Persetujuan ({{ $pendingUsers->count() }})
            </h2>
        </div>

        <div class="bg-white rounded-lg border border-secondary-100 overflow-x-auto">
            <table class="w-full min-w-[600px]">
                <thead class="bg-secondary-50/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Nama</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Peran</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Waktu Daftar</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($pendingUsers as $pUser)
                    <tr>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <span class="h-8 w-8 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold mr-3">
                                    {{ substr($pUser->name, 0, 1) }}
                                </span>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $pUser->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $pUser->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                {{ $pUser->getRoleDisplayName() }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $pUser->created_at->diffForHumans() }}
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            <form action="{{ route('users.approve', $pUser) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-white bg-green-600 hover:bg-green-700 shadow-sm focus:outline-none ring-1 ring-offset-1 ring-green-600">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Terima
                                </button>
                            </form>
                            <form action="{{ route('users.reject', $pUser) }}" method="POST" class="inline js-confirm-form"
                                  data-confirm-title="Tolak Pendaftar"
                                  data-confirm-message="Tolak dan hapus data pendaftar {{ $pUser->name }}?"
                                  data-confirm-button="Ya, Tolak">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-red-700 bg-red-100 hover:bg-red-200 focus:outline-none ring-1 ring-offset-1 ring-red-500">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                    Tolak
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Mobile Card View -->
        <div class="md:hidden divide-y divide-gray-100">
            @forelse($users as $user)
            <div class="p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center min-w-0">
                        <div class="w-10 h-10 rounded-full overflow-hidden mr-3 bg-gray-100 shrink-0">
                            <img src="{{ $user->avatar_url }}" 
                                 alt="{{ $user->name }}" 
                                 class="w-full h-full object-cover"
                                 onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&color=7F9CF5&background=EBF4FF'">
                        </div>
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900 truncate">{{ $user->name }}</p>
                            <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium shrink-0 ml-2
                        @if($user->role === 'admin_tenant') bg-slate-100 text-slate-700
                        @elseif($user->role === 'staff_tenant') bg-primary-100 text-primary-700
                        @elseif($user->role === 'mahasiswa') bg-green-100 text-green-700
                        @else bg-secondary-100 text-secondary-700 @endif">
                        {{ $user->getRoleDisplayName() }}
                    </span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <div class="text-gray-500">
                        <span class="font-mono">{{ $user->username }}</span>
                        @if($user->identity_number)
                            <span class="mx-1">•</span>
                            <span>{{ $user->identity_number }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        <a href="{{ route('users.edit', $user) }}" 
                           class="p-2 text-secondary-600 hover:bg-secondary-50 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </a>
                        <form method="POST" action="{{ route('users.reset-password', $user) }}" class="js-confirm-form"
                              data-confirm-title="Reset Password"
                              data-confirm-message="Reset password {{ $user->name }} ke default (Mahasiswa123!)?"
                              data-confirm-button="Reset Password">
                            @csrf
                            <button type="submit" class="p-2 text-danger-600 hover:bg-danger-50 rounded-lg" title="Reset Password">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('users.destroy', $user) }}" class="js-confirm-form"
                              data-confirm-title="Hapus Pengguna"
                              data-confirm-message="Yakin ingin menghapus pengguna {{ $user->name }}? Tindakan ini tidak dapat dibatalkan."
                              data-confirm-button="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 text-danger-600 hover:bg-danger-50 rounded-lg" title="Hapus">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-12 text-center text-gray-500">
                <svg class="w-12 h-12 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="font-medium">Belum ada pengguna</p>
            </div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500">Pengguna</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500">Username</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500">Peran</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500">Indeks Perilaku</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500">NIK/NIM</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($users as $user)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full overflow-hidden mr-3 bg-gray-100">
                                    <img src="{{ $user->avatar_url }}" 
                                         alt="{{ $user->name }}" 
                                         class="w-full h-full object-cover"
                                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&color=7F9CF5&background=EBF4FF'">
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-gray-900 font-mono text-sm">{{ $user->username }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                @if($user->role === 'admin_tenant') bg-purple-100 text-purple-700
                                @elseif($user->role === 'staff_tenant') bg-primary-100 text-primary-700
                                @elseif($user->role === 'mahasiswa') bg-green-100 text-green-700
                                @else bg-secondary-100 text-secondary-700 @endif">
                                {{ $user->getRoleDisplayName() }}
                            </span>
                            @if($user->role === 'staff_tenant' && !empty($user->assigned_categories))
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach($user->assigned_categories as $cat)
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] capitalize">{{ $cat }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2 text-xs font-medium">
                                <span class="px-2 py-0.5 rounded bg-green-100 text-green-700" title="Aduan Positif">
                                    +{{ $user->positive_index }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600" title="Aduan Netral">
                                    {{ $user->neutral_index }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-red-100 text-red-700" title="Aduan Negatif">
                                    -{{ $user->negative_index }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            {{ $user->identity_number ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="{{ route('users.edit', $user) }}" 
                                   class="p-2 text-secondary-600 hover:bg-secondary-50 rounded-lg transition-colors"
                                   title="Edit">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                <form method="POST" action="{{ route('users.reset-password', $user) }}" class="js-confirm-form"
                                      data-confirm-title="Reset Password"
                                      data-confirm-message="Reset password {{ $user->name }} ke default (Mahasiswa123!)?"
                                      data-confirm-button="Reset Password">
                                    @csrf
                                    <button type="submit" 
                                            class="p-2 text-danger-600 hover:bg-danger-50 rounded-lg transition-colors"
                                            title="Reset Password">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('users.destroy', $user) }}" class="js-confirm-form"
                                      data-confirm-title="Hapus Pengguna"
                                      data-confirm-message="Yakin ingin menghapus pengguna {{ $user->name }}? Tindakan ini tidak dapat dibatalkan."
                                      data-confirm-button="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="p-2 text-danger-600 hover:bg-danger-50 rounded-lg transition-colors"
                                            title="Hapus">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <p class="font-medium">Belum ada pengguna</p>
                            <p class="text-sm">Tambahkan dosen atau mahasiswa baru</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    <!-- Custom Confirmation Modal -->
    <div id="user-confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md p-6 transform transition-all">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 id="confirm-modal-title" class="text-lg font-semibold text-gray-900">Konfirmasi</h3>
                    <p id="confirm-modal-message" class="mt-1 text-sm text-gray-600"></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" id="confirm-modal-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Batal
                </button>
                <button type="button" id="confirm-modal-submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('user-confirm-modal');
            const titleEl = document.getElementById('confirm-modal-title');
            const messageEl = document.getElementById('confirm-modal-message');
            const cancelBtn = document.getElementById('confirm-modal-cancel');
            const submitBtn = document.getElementById('confirm-modal-submit');
            let activeForm = null;

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                activeForm = null;
            }

            document.addEventListener('submit', function (e) {
                const form = e.target.closest('.js-confirm-form');
                if (!form) return;
                e.preventDefault();
                activeForm = form;
                titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi';
                messageEl.textContent = form.dataset.confirmMessage || 'Yakin ingin melanjutkan?';
                submitBtn.textContent = form.dataset.confirmButton || 'Ya, Lanjutkan';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });

            cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });
            submitBtn.addEventListener('click', () => {
                if (activeForm) {
                    const formToSubmit = activeForm;
                    closeModal();
                    formToSubmit.submit();
                }
            });
        })();
    </script>
</x-layouts.app>
