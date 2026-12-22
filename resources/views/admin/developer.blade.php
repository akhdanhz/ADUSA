<x-layouts.app title="Developer Mode">
    <div class="max-w-6xl mx-auto space-y-6">
        <!-- Header & Toggle -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Developer Mode</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $devEnabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $devEnabled ? 'AKTIF' : 'NONAKTIF' }}
                    </span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Tampilkan status/timeout Gemini AI di halaman detail aduan, input aduan massal (bulk), dan proses antrean AI satu per satu.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.developer.toggle') }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ $devEnabled ? '0' : '1' }}">
                <button type="submit" class="px-4 py-2.5 rounded-lg text-sm font-medium text-white transition-colors {{ $devEnabled ? 'bg-red-600 hover:bg-red-700' : 'bg-primary-600 hover:bg-primary-700' }}">
                    {{ $devEnabled ? 'Matikan Developer Mode' : 'Nyalakan Developer Mode' }}
                </button>
            </form>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <!-- Bulk Input Aduan -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">Bulk Input Aduan</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                    Aduan disimpan terpisah sebagai milik mahasiswa terpilih tanpa langsung memanggil Gemini AI (hemat token).
                </p>

                <form method="POST" action="{{ route('admin.developer.bulk-reports') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tenant Target *</label>
                        <select name="tenant_id" id="dev-tenant-select" required class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm">
                            <option value="">-- Pilih Perguruan Tinggi (Tenant) --</option>
                            @foreach($tenants as $tenant)
                                <option value="{{ $tenant->id }}" {{ old('tenant_id') == $tenant->id ? 'selected' : '' }}>
                                    {{ $tenant->name }} ({{ $tenant->join_code ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                        @error('tenant_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mahasiswa Pembuat *</label>
                        <select name="user_id" id="dev-student-select" required class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm">
                            <option value="">-- Pilih Tenant terlebih dahulu --</option>
                        </select>
                        @error('user_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Daftar Aduan (1 baris = 1 aduan)
                        </label>
                        <textarea name="bulk_text" rows="6" placeholder="Format: Judul Aduan | Isi aduan lengkap&#10;Contoh:&#10;Lampu Mati | Lampu ruang 101 mati sejak pagi sehingga gelap.&#10;AC Bocor | AC di lab komputer meneteskan air ke meja." class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm font-mono">{{ old('bulk_text') }}</textarea>
                        <p class="text-xs text-gray-400 mt-1">Atau pisahkan aduan multi-baris dengan baris <code>---</code>.</p>
                        @error('bulk_text') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Atau Upload CSV (opsional)</label>
                        <input type="file" name="csv_file" accept=".csv,.txt" class="w-full text-xs text-gray-600 dark:text-gray-300">
                        <p class="text-xs text-gray-400 mt-1">Kolom CSV: <code>title,content,category</code> (atau <code>judul,isi,kategori</code>).</p>
                    </div>

                    <button type="submit" class="w-full btn-primary py-2.5 text-sm font-medium">
                        Simpan ke Antrean Aduan
                    </button>
                </form>
            </div>

            <!-- Sequential AI Queue -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Antrean Analisis Gemini AI</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Diproses satu per satu (antre) agar hemat token & bebas 503/rate limit.</p>
                    </div>
                    <span id="queue-remaining-badge" class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        {{ $pendingCount }} antre
                    </span>
                </div>

                <div class="flex gap-2 my-4">
                    <button type="button" id="btn-start-queue" onclick="startAiQueue()" class="flex-1 btn-primary py-2 text-sm font-medium disabled:opacity-50" {{ $pendingCount === 0 ? 'disabled' : '' }}>
                        Proses Satu per Satu
                    </button>
                    <button type="button" id="btn-stop-queue" onclick="stopAiQueue()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg text-sm font-medium hidden">
                        Jeda
                    </button>
                </div>

                <div id="queue-log" class="flex-1 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2 max-h-80 overflow-y-auto text-xs font-mono">
                    @forelse($pendingReports as $rep)
                        <div id="queue-item-{{ $rep->id }}" class="flex items-center justify-between py-1 border-b border-gray-200 dark:border-gray-800 last:border-0">
                            <span class="truncate pr-2">#{{ $rep->id }} — {{ $rep->title }} ({{ $rep->tenant->name ?? '-' }})</span>
                            <span class="text-amber-600 shrink-0">Menunggu</span>
                        </div>
                    @empty
                        <p class="text-gray-400 text-center py-6">Tidak ada aduan yang menunggu analisis AI.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        const tenantSelect = document.getElementById('dev-tenant-select');
        const studentSelect = document.getElementById('dev-student-select');

        async function loadStudents(tenantId) {
            studentSelect.innerHTML = '<option value="">Memuat mahasiswa...</option>';
            if (!tenantId) {
                studentSelect.innerHTML = '<option value="">-- Pilih Tenant terlebih dahulu --</option>';
                return;
            }
            try {
                const res = await fetch(`/admin/developer/tenants/${tenantId}/students`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.students || data.students.length === 0) {
                    studentSelect.innerHTML = '<option value="">Tidak ada mahasiswa pada tenant ini</option>';
                    return;
                }
                studentSelect.innerHTML = data.students.map(s =>
                    `<option value="${s.id}">${s.name} (${s.username}${s.identity_number ? ' • ' + s.identity_number : ''})</option>`
                ).join('');
            } catch (e) {
                studentSelect.innerHTML = '<option value="">Gagal memuat mahasiswa</option>';
            }
        }

        tenantSelect?.addEventListener('change', (e) => loadStudents(e.target.value));
        if (tenantSelect?.value) loadStudents(tenantSelect.value);

        let queueRunning = false;

        async function startAiQueue() {
            if (queueRunning) return;
            queueRunning = true;
            document.getElementById('btn-start-queue').disabled = true;
            document.getElementById('btn-stop-queue').classList.remove('hidden');

            const logBox = document.getElementById('queue-log');
            const badge = document.getElementById('queue-remaining-badge');

            while (queueRunning) {
                try {
                    const res = await fetch("{{ route('admin.developer.process-next-ai') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({})
                    });
                    const data = await res.json();
                    badge.textContent = `${data.remaining ?? 0} antre`;

                    if (data.report) {
                        const row = document.getElementById(`queue-item-${data.report.id}`);
                        const statusText = data.debug?.status === 'ok'
                            ? `OK (${data.debug.model}, ${data.debug.duration_ms}ms) -> ${data.report.category}/${data.report.urgency}/${data.report.sentiment}`
                            : `FALLBACK (${data.debug?.error || 'error'})`;
                        const colorClass = data.debug?.status === 'ok' ? 'text-green-600' : 'text-red-600';

                        if (row) {
                            row.lastElementChild.className = `${colorClass} shrink-0`;
                            row.lastElementChild.textContent = statusText;
                        } else {
                            logBox.insertAdjacentHTML('afterbegin', `<div class="${colorClass}">#${data.report.id}: ${statusText}</div>`);
                        }
                    }

                    if (data.done) {
                        queueRunning = false;
                        break;
                    }
                } catch (e) {
                    logBox.insertAdjacentHTML('afterbegin', `<div class="text-red-600">Error koneksi saat memproses antrean.</div>`);
                    queueRunning = false;
                    break;
                }
            }

            document.getElementById('btn-start-queue').disabled = false;
            document.getElementById('btn-stop-queue').classList.add('hidden');
        }

        function stopAiQueue() {
            queueRunning = false;
        }
    </script>
</x-layouts.app>
