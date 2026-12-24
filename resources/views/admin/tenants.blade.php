<x-layouts.app title="Semua Perguruan Tinggi">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Monitoring Perguruan Tinggi</h1>
        <p class="text-gray-600 mt-1">Kelola dan pantau semua perguruan tinggi terdaftar</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-sm text-gray-500">Total Perguruan Tinggi</p>
            <p class="text-2xl font-bold text-gray-900">{{ $totalTenants }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-sm text-gray-500">Aktif</p>
            <p class="text-2xl font-bold text-green-600">{{ $activeTenants }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-sm text-gray-500">Menunggu Aktivasi</p>
            <p class="text-2xl font-bold text-amber-600">{{ $pendingActivationTenants }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-sm text-gray-500">Dinonaktifkan</p>
            <p class="text-2xl font-bold text-red-600">{{ $suspendedTenants }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-sm text-gray-500">Total User</p>
            <p class="text-2xl font-bold text-primary-600">{{ $totalUsers }}</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                    class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary-500"
                    placeholder="Cari nama, email, atau Kode PT...">
            </div>
            <div class="sm:w-48">
                <select name="status" class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="pending_activation" {{ request('status') == 'pending_activation' ? 'selected' : '' }}>Menunggu Aktivasi</option>
                    <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Dinonaktifkan</option>
                </select>
            </div>
            <button type="submit" class="btn-secondary py-2">Filter</button>
        </form>
    </div>

    <!-- Tenants Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Perguruan Tinggi</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Kode PT</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Users</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Terdaftar</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($tenants as $tenant)
                    @php
                        $adminUser = $tenant->users->first();
                        $isPendingActivation = $adminUser && is_null($adminUser->email_verified_at);
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-900">{{ $tenant->name }}</p>
                                <p class="text-sm text-gray-500">{{ $tenant->email }}</p>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 font-mono">{{ $tenant->institution_code ?? '-' }}</td>
                        <td class="px-6 py-4 text-gray-900 font-semibold">{{ $tenant->users_count }}</td>
                        <td class="px-6 py-4">
                            @if($tenant->isSuspended())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                    Dinonaktifkan
                                </span>
                            @elseif($isPendingActivation)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                                    Menunggu Aktivasi
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                    Aktif
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600">{{ $tenant->created_at->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-right space-x-2">
                            @if($isPendingActivation)
                                <form method="POST" action="{{ route('admin.tenant.manual-activate', $tenant) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-green-600 hover:text-green-700 font-medium text-sm">
                                        Aktivasi
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.tenant.detail', $tenant) }}" class="text-primary-600 hover:text-primary-700 font-medium text-sm">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            Tidak ada perguruan tinggi ditemukan
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $tenants->withQueryString()->links() }}
        </div>
        @endif
    </div>
</x-layouts.app>
