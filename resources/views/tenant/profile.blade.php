<x-layouts.app title="Profil Perguruan Tinggi">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Profil Perguruan Tinggi</h1>
        <p class="text-gray-600 mt-1">Kelola informasi Perguruan Tinggi Anda</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Tenant Info Card -->
        <div class="lg:col-span-2 min-w-0 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form method="POST" action="{{ route('tenant.profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2 bg-primary-50 border border-primary-200 rounded-xl p-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-primary-900">Kode Gabung Perguruan Tinggi (Join Code)</h3>
                            <p class="text-xs text-primary-700 mt-1">Bagikan kode ini kepada mahasiswa/dosen untuk mendaftar mandiri.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <code class="px-3 py-1 bg-white border border-primary-300 rounded-lg text-lg font-mono font-bold text-primary-700 tracking-wider select-all">{{ $tenant->join_code }}</code>
                            <button type="button" onclick="navigator.clipboard.writeText('{{ $tenant->join_code }}'); alert('Kode berhasil disalin!')" 
                                class="p-2 text-primary-600 hover:bg-primary-100 rounded-lg transition-colors" title="Salin Kode">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Perguruan Tinggi *</label>
                        <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required maxlength="100"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('name') border-danger-500 @enderror">
                        @error('name')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email Perguruan Tinggi *</label>
                        <div class="flex gap-2">
                            <input type="email" id="tenant-email-input" name="email" value="{{ old('email', $tenant->email) }}" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('email') border-danger-500 @enderror">
                            <button type="button" id="validate-tenant-email-btn" onclick="validateTenantEmail()"
                                class="px-4 py-3 bg-primary-600 text-white text-sm font-medium rounded-xl hover:bg-primary-700 transition-colors shrink-0">
                                Validasi
                            </button>
                        </div>
                        <p id="tenant-email-status" class="hidden text-xs mt-1.5"></p>
                        @error('email')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Kode PT</label>
                        <input type="text" name="institution_code" value="{{ old('institution_code', $tenant->institution_code) }}" maxlength="20" pattern="[0-9]*"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('institution_code') border-danger-500 @enderror">
                        @error('institution_code')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Telepon</label>
                        <input type="tel" name="phone" value="{{ old('phone', $tenant->phone) }}"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('phone') border-danger-500 @enderror"
                            placeholder="08123456789">
                        <p class="mt-1 text-xs text-gray-500">Format: 08xxx atau +628xxx</p>
                        @error('phone')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Website</label>
                        <input type="url" name="website" value="{{ old('website', $tenant->website) }}"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('website') border-danger-500 @enderror"
                            placeholder="https://perguruantinggi.ac.id">
                        @error('website')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Provinsi</label>
                        <select name="province" id="province-select"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="">Pilih Provinsi</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Kota/Kabupaten</label>
                        <select name="city" id="city-select" disabled
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 text-gray-500">
                            <option value="">Pilih Provinsi Terlebih Dahulu</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
                        <textarea name="address" rows="3" maxlength="500"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none">{{ old('address', $tenant->address) }}</textarea>
                    </div>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="btn-primary">
                        <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <!-- Statistik Perguruan Tinggi -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Statistik</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Pengguna</span>
                        <span class="font-semibold text-gray-900">{{ $tenant->users()->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Staff</span>
                        <span class="font-semibold text-gray-900">{{ $tenant->staff()->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Mahasiswa</span>
                        <span class="font-semibold text-gray-900">{{ $tenant->students()->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', async () => {
        const provinceSelect = document.getElementById('province-select');
        const citySelect = document.getElementById('city-select');
        
        const toTitleCase = (str) => {
            return str.replace(/\w\S*/g, (txt) => {
                return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
            });
        };

        const oldProvince = "{{ old('province', $tenant->province) }}";
        const oldCity = "{{ old('city', $tenant->city) }}";

        try {
            const response = await fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
            let provinces = await response.json();
            provinces.sort((a, b) => a.name.localeCompare(b.name));

            provinces.forEach(province => {
                const option = document.createElement('option');
                const name = toTitleCase(province.name);
                option.value = name;
                option.textContent = name;
                option.dataset.id = province.id;
                
                if (oldProvince && oldProvince === name) {
                    option.selected = true;
                }
                
                provinceSelect.appendChild(option);
            });

            if (oldProvince) {
                const selectedOption = Array.from(provinceSelect.options).find(opt => opt.value === oldProvince);
                if (selectedOption) {
                    loadCities(selectedOption.dataset.id, oldCity);
                }
            }

        } catch (error) {
            console.error('Error fetching provinces:', error);
            provinceSelect.innerHTML += '<option value="">Gagal memuat data</option>';
        }

        provinceSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const provinceId = selectedOption.dataset.id;
            
            if (provinceId) {
                loadCities(provinceId);
            } else {
                citySelect.innerHTML = '<option value="">Pilih Provinsi Terlebih Dahulu</option>';
                citySelect.disabled = true;
                citySelect.classList.add('bg-gray-50', 'text-gray-500');
            }
        });

        async function loadCities(provinceId, selectedCity = null) {
            citySelect.innerHTML = '<option value="">Loading...</option>';
            citySelect.disabled = true;
            citySelect.classList.remove('bg-gray-50', 'text-gray-500');

            try {
                const response = await fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${provinceId}.json`);
                let regencies = await response.json();
                regencies.sort((a, b) => a.name.localeCompare(b.name));

                citySelect.innerHTML = '<option value="">Pilih Kota/Kabupaten</option>';
                
                regencies.forEach(regency => {
                    const option = document.createElement('option');
                    const name = toTitleCase(regency.name);
                    option.value = name;
                    option.textContent = name;
                    
                    if (selectedCity && selectedCity === name) {
                        option.selected = true;
                    }
                    
                    citySelect.appendChild(option);
                });
                
                citySelect.disabled = false;
            } catch (error) {
                console.error('Error fetching regencies:', error);
                citySelect.innerHTML = '<option value="">Gagal memuat kota</option>';
            }
        }
    });

    async function validateTenantEmail() {
        const input = document.getElementById('tenant-email-input');
        const btn = document.getElementById('validate-tenant-email-btn');
        const status = document.getElementById('tenant-email-status');
        const email = input.value.trim();

        if (!email) {
            status.textContent = 'Masukkan alamat email terlebih dahulu.';
            status.className = 'text-xs mt-1.5 text-danger-600';
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Mengirim...';
        status.className = 'hidden text-xs mt-1.5';

        try {
            const res = await fetch('{{ route('tenant.profile.validate-email') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ email })
            });
            const data = await res.json();
            const msg = data.message || (data.errors && data.errors.email ? data.errors.email[0] : 'Gagal memvalidasi email.');
            status.textContent = msg;
            status.className = 'text-xs mt-1.5 ' + (res.ok && data.success ? 'text-green-600 font-medium' : 'text-danger-600');
        } catch (err) {
            status.textContent = 'Terjadi kesalahan koneksi saat validasi email.';
            status.className = 'text-xs mt-1.5 text-danger-600';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Validasi';
        }
    }
</script>
</x-layouts.app>
