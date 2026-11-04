<x-layouts.app title="Tambah Pengguna">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Tambah Pengguna Baru</h1>
        <p class="text-gray-600 mt-1">Tambahkan dosen atau mahasiswa ke perguruan tinggi Anda</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-6">
            @csrf

            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                    Nama Lengkap <span class="text-danger-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="50" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('name') border-danger-500 @enderror"
                    placeholder="Masukkan nama lengkap (huruf dan spasi saja)">
                <p class="mt-1 text-sm text-gray-500">Maksimal 50 karakter, hanya huruf dan spasi</p>
                @error('name')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                    Email <span class="text-danger-500">*</span>
                </label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('email') border-danger-500 @enderror"
                    placeholder="contoh@email.com">
                @error('email')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                    Username <span class="text-danger-500">*</span>
                </label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" 
                    minlength="8" maxlength="30" required pattern="[a-z0-9]+"
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('username') border-danger-500 @enderror"
                    placeholder="username123">
                <p class="mt-1 text-sm text-gray-500">8-30 karakter, huruf kecil dan angka saja, tanpa spasi</p>
                @error('username')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Role -->
            <div>
                <label for="role" class="block text-sm font-medium text-gray-700 mb-2">
                    Peran <span class="text-danger-500">*</span>
                </label>
                <select id="role" name="role" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('role') border-danger-500 @enderror">
                    <option value="">Pilih peran pengguna</option>
                    <option value="pimpinan" {{ old('role') == 'pimpinan' ? 'selected' : '' }}>Manajemen Perguruan Tinggi</option>
                    <option value="staf_kemahasiswaan" {{ old('role') == 'staf_kemahasiswaan' ? 'selected' : '' }}>Staf Kemahasiswaan</option>
                    <option value="dosen" {{ old('role') == 'dosen' ? 'selected' : '' }}>Dosen</option>
                    <option value="mahasiswa" {{ old('role') == 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                </select>
                @error('role')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- NIK/NIM -->
            <div>
                <label for="identity_number" class="block text-sm font-medium text-gray-700 mb-2">
                    NIK/NIM
                </label>
                <input type="text" id="identity_number" name="identity_number" value="{{ old('identity_number') }}" 
                    maxlength="20" pattern="[0-9]*"
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('identity_number') border-danger-500 @enderror"
                    placeholder="Masukkan NIK (dosen) atau NIM (mahasiswa)">
                <p class="mt-1 text-sm text-gray-500">Angka saja, maksimal 20 digit</p>
                @error('identity_number')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phone -->
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                    Nomor HP
                </label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('phone') border-danger-500 @enderror"
                    placeholder="08123456789">
                <p class="mt-1 text-sm text-gray-500">Format: 08xxx atau +628xxx</p>
                @error('phone')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                    Password <span class="text-danger-500">*</span>
                </label>
                <input type="password" id="password" name="password" required minlength="8"
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('password') border-danger-500 @enderror"
                    placeholder="Minimal 8 karakter">
                <p class="mt-1 text-sm text-gray-500">Min 8 karakter, harus ada huruf besar, kecil, angka, dan simbol</p>
                @error('password')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                    Konfirmasi Password <span class="text-danger-500">*</span>
                </label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                    placeholder="Ulangi password">
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end space-x-4 pt-4">
                <a href="{{ route('users.index') }}" class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium">
                    Batal
                </a>
                <button type="submit" class="btn-primary">
                    <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
