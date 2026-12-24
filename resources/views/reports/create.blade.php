<x-layouts.app title="Buat Aduan">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Buat Aduan Baru</h1>
        <p class="text-gray-600 mt-1">Isi formulir untuk membuat aduan</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <form id="reportForm" method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data"
            class="space-y-6">
            @csrf

            <!-- Title Input -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                    Judul Aduan <span class="text-danger-500">*</span>
                </label>
                <input type="text" id="title" name="title" maxlength="100" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('title') border-danger-500 @enderror"
                    placeholder="Tuliskan judul aduan Anda..."
                    value="{{ old('title') }}">
                <div class="flex justify-between mt-1">
                    <p class="text-sm text-gray-500">Tuliskan judul yang singkat dan jelas</p>
                    <p class="text-sm text-gray-500"><span id="titleCount">0</span>/100</p>
                </div>
                @error('title')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>

            <!-- Content -->
            <div>
                <label for="content" class="block text-sm font-medium text-gray-700 mb-2">
                    Isi Aduan <span class="text-danger-500">*</span>
                </label>
                <textarea id="content" name="content" rows="6" minlength="20" maxlength="2000" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none @error('content') border-danger-500 @enderror"
                    placeholder="Jelaskan aduan Anda secara detail...">{{ old('content') }}</textarea>
                <div class="flex justify-between mt-1">
                    <p class="text-sm text-gray-500">Minimal 20, maksimal 2000 karakter</p>
                    <p class="text-sm text-gray-500"><span id="charCount">0</span>/2000</p>
                </div>
                @error('content')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>

            <!-- Auto Category Info -->
            <div class="flex items-center gap-2 text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-xl px-4 py-3">
                <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span>Kategori aduan akan ditentukan secara otomatis oleh sistem AI berdasarkan isi aduan Anda.</span>
            </div>

            <!-- Attachment -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Lampiran (Opsional)</label>
                <div
                    class="border border-gray-200 bg-white rounded-lg p-6 text-center hover:border-primary-400 focus-within:ring-2 focus-within:ring-primary-500 transition-colors">
                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="hidden" id="attachment">
                    <label for="attachment" class="cursor-pointer">
                        <svg class="w-12 h-12 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        <p class="text-gray-600">Klik untuk upload file</p>
                        <p class="text-sm text-gray-500">JPG/PNG (maks 10MB, auto-kompres) atau PDF (maks 3MB)</p>
                    </label>
                    <p id="fileName" class="mt-2 text-sm text-primary-600 font-medium hidden"></p>
                </div>
                @error('attachment')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>

            <!-- Anonymous Reporting Toggle -->
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                <label class="flex items-start cursor-pointer">
                    <input type="checkbox" name="is_anonymous" id="is_anonymous" value="1"
                        class="mt-1 w-5 h-5 text-amber-600 border-amber-300 rounded focus:ring-amber-500">
                    <div class="ml-3">
                        <span class="font-medium text-amber-800">Kirim sebagai Anonim</span>
                        <p class="text-sm text-amber-700 mt-1">Identitas Anda akan disembunyikan dari pihak perguruan tinggi.
                            Maksimal 2 aduan anonim per hari.</p>
                    </div>
                </label>
                <input type="hidden" name="device_fingerprint" id="device_fingerprint" value="">
                @error('is_anonymous')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>

            <!-- Info Box -->
            <div class="bg-primary-50 border border-primary-100 rounded-xl p-4">
                <div class="flex">
                    <svg class="w-5 h-5 text-primary-500 mr-3 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="text-sm text-primary-700">
                        <p class="font-medium">Klasifikasi Otomatis</p>
                        <p class="mt-1">Aduan Anda akan dianalisis secara otomatis untuk klasifikasi awal.</p>
                    </div>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end space-x-4 pt-4">
                <a href="{{ route('reports.index') }}" class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium"
                    id="cancel-btn">Batal</a>
                <button type="submit" id="submit-btn" class="btn-primary relative">
                    <!-- Normal State -->
                    <span id="btn-text" class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        Kirim Aduan
                    </span>
                    <!-- Loading State -->
                    <span id="btn-loading" class="hidden flex items-center">
                        <svg class="animate-spin w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span id="loading-text">Mengirim...</span>
                    </span>
                </button>
            </div>
        </form>
    </div>

    <script>
        // Form submit handler - prevent double submit without blocking popup
        document.getElementById('reportForm').addEventListener('submit', function () {
            const submitBtn = document.getElementById('submit-btn');
            const btnText = document.getElementById('btn-text');
            const btnLoading = document.getElementById('btn-loading');
            const cancelBtn = document.getElementById('cancel-btn');

            setTimeout(() => {
                submitBtn.disabled = true;
                cancelBtn.style.pointerEvents = 'none';
                cancelBtn.style.opacity = '0.5';
                btnText.classList.add('hidden');
                btnLoading.classList.remove('hidden');
            }, 0);
        });

        // Title character counter
        const titleInput = document.getElementById('title');
        const titleCount = document.getElementById('titleCount');
        if (titleInput && titleCount) {
            titleCount.textContent = titleInput.value.length;
            titleInput.addEventListener('input', function () {
                titleCount.textContent = this.value.length;
            });
        }

        // Character counter
        const content = document.getElementById('content');
        const charCount = document.getElementById('charCount');
        content.addEventListener('input', function () {
            charCount.textContent = this.value.length;
        });

        // File name display
        const fileInput = document.getElementById('attachment');
        const fileName = document.getElementById('fileName');
        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                fileName.textContent = this.files[0].name;
                fileName.classList.remove('hidden');
            }
        });
    </script>
</x-layouts.app>