<?php if (isset($component)) { $__componentOriginalfa710ee477a7171fb238cadd060c5959 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfa710ee477a7171fb238cadd060c5959 = $attributes; } ?>
<?php $component = App\View\Components\Layouts\App::resolve(['title' => 'Buat Laporan'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\Layouts\App::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Buat Laporan Baru</h1>
        <p class="text-gray-600 mt-1">Isi formulir untuk membuat laporan</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <form id="reportForm" method="POST" action="<?php echo e(route('reports.store')); ?>" enctype="multipart/form-data"
            class="space-y-6">
            <?php echo csrf_field(); ?>

            <!-- Title Input -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                    Judul Laporan <span class="text-danger-500">*</span>
                </label>
                <input type="text" id="title" name="title" maxlength="100" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                    placeholder="Tuliskan judul laporan Anda..."
                    value="<?php echo e(old('title')); ?>">
                <div class="flex justify-between mt-1">
                    <p class="text-sm text-gray-500">Tuliskan judul yang singkat dan jelas</p>
                    <p class="text-sm text-gray-500"><span id="titleCount">0</span>/100</p>
                </div>
                <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-danger-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <!-- Accused Persons (Multi-select with tags) -->
            <?php if(isset($reportableUsers) && $reportableUsers->count() > 0): ?>
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Orang yang Dilaporkan <span class="text-gray-400 font-normal">(Opsional, bisa lebih dari
                            satu)</span>
                    </label>

                    <!-- Tag-style input container -->
                    <div id="accusedContainer"
                        class="w-full min-h-[48px] px-3 py-2 border border-gray-200 rounded-xl focus-within:ring-2 focus-within:ring-primary-500 focus-within:border-transparent bg-white">
                        <!-- Selected tags will appear here -->
                        <div id="selectedTags" class="flex flex-wrap gap-2 mb-2"></div>

                        <!-- Search input -->
                        <input type="text" id="accusedSearch" placeholder="Ketik nama untuk mencari..."
                            class="w-full border-0 focus:ring-0 p-0 text-sm placeholder-gray-400" autocomplete="off">

                        <!-- Hidden inputs for form submission -->
                        <div id="hiddenInputs"></div>
                    </div>

                    <!-- Dropdown suggestions -->
                    <div id="accusedDropdown"
                        class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-xl shadow-lg max-h-60 overflow-y-auto">
                        <?php
                            $groupedUsers = $reportableUsers->groupBy(function ($user) {
                                return match ($user->role) {
                                    'siswa' => 'Mahasiswa',
                                    'guru' => 'Dosen',
                                    'staf_kesiswaan' => 'Staf Kemahasiswaan',
                                    default => 'Lainnya'
                                };
                            });
                        ?>
                        <?php $__currentLoopData = $groupedUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $roleLabel => $users): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="px-3 py-2 bg-gray-50 text-xs font-semibold text-gray-500 uppercase border-b">
                                <?php echo e($roleLabel); ?></div>
                            <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="accused-option px-4 py-2 hover:bg-primary-50 cursor-pointer flex items-center justify-between"
                                    data-id="<?php echo e($person->id); ?>" data-name="<?php echo e($person->name); ?>" data-role="<?php echo e($roleLabel); ?>">
                                    <span><?php echo e($person->name); ?></span>
                                    <span class="text-xs text-gray-400"><?php echo e($roleLabel); ?></span>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <p class="mt-1 text-sm text-gray-500">Kosongkan jika laporan bersifat umum (misal: kerusakan fasilitas).
                        Laporan umum tidak mempengaruhi indeks siapapun.</p>
                    <?php $__errorArgs = ['accused_user_ids'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-danger-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            <?php endif; ?>

            <!-- Content -->
            <div>
                <label for="content" class="block text-sm font-medium text-gray-700 mb-2">
                    Isi Laporan <span class="text-danger-500">*</span>
                </label>
                <textarea id="content" name="content" rows="6" minlength="20" maxlength="2000" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none <?php $__errorArgs = ['content'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                    placeholder="Jelaskan laporan Anda secara detail..."><?php echo e(old('content')); ?></textarea>
                <div class="flex justify-between mt-1">
                    <p class="text-sm text-gray-500">Minimal 20, maksimal 2000 karakter</p>
                    <p class="text-sm text-gray-500"><span id="charCount">0</span>/2000</p>
                </div>
                <?php $__errorArgs = ['content'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-danger-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <!-- Category Selection -->
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                    Kategori Pengaduan
                    <span class="text-gray-400 font-normal text-xs ml-1">(Opsional — AI akan menentukan jika tidak dipilih)</span>
                </label>
                <div class="relative">
                    <select id="category" name="category"
                        class="w-full px-4 py-3 pr-10 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent appearance-none bg-white text-gray-700 <?php $__errorArgs = ['category'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <option value="">🤖 Biarkan AI menentukan kategori</option>
                        <optgroup label="── Perilaku & Sosial">
                            <option value="perilaku"      <?php echo e(old('category') == 'perilaku'      ? 'selected' : ''); ?>>🧑‍⚖️ Perilaku</option>
                            <option value="bullying"      <?php echo e(old('category') == 'bullying'      ? 'selected' : ''); ?>>🚫 Bullying / Perundungan</option>
                            <option value="keamanan"      <?php echo e(old('category') == 'keamanan'      ? 'selected' : ''); ?>>🔒 Keamanan</option>
                            <option value="sosial"        <?php echo e(old('category') == 'sosial'        ? 'selected' : ''); ?>>🤝 Sosial</option>
                            <option value="keagamaan"     <?php echo e(old('category') == 'keagamaan'     ? 'selected' : ''); ?>>🕌 Keagamaan</option>
                        </optgroup>
                        <optgroup label="── Akademik">
                            <option value="akademik"      <?php echo e(old('category') == 'akademik'      ? 'selected' : ''); ?>>📚 Akademik</option>
                            <option value="kehadiran"     <?php echo e(old('category') == 'kehadiran'     ? 'selected' : ''); ?>>📅 Kehadiran</option>
                            <option value="prestasi"      <?php echo e(old('category') == 'prestasi'      ? 'selected' : ''); ?>>🏆 Prestasi</option>
                            <option value="kurikulum"     <?php echo e(old('category') == 'kurikulum'     ? 'selected' : ''); ?>>📋 Kurikulum</option>
                            <option value="guru"          <?php echo e(old('category') == 'guru'          ? 'selected' : ''); ?>>👨‍🏫 Dosen / Tenaga Pengajar</option>
                            <option value="laboratorium"  <?php echo e(old('category') == 'laboratorium'  ? 'selected' : ''); ?>>🔬 Laboratorium</option>
                            <option value="perpustakaan"  <?php echo e(old('category') == 'perpustakaan'  ? 'selected' : ''); ?>>📖 Perpustakaan</option>
                        </optgroup>
                        <optgroup label="── Fasilitas & Infrastruktur">
                            <option value="fasilitas"     <?php echo e(old('category') == 'fasilitas'     ? 'selected' : ''); ?>>🏫 Fasilitas Umum</option>
                            <option value="kebersihan"    <?php echo e(old('category') == 'kebersihan'    ? 'selected' : ''); ?>>🧹 Kebersihan</option>
                            <option value="kantin"        <?php echo e(old('category') == 'kantin'        ? 'selected' : ''); ?>>🍽️ Kantin</option>
                            <option value="transportasi"  <?php echo e(old('category') == 'transportasi'  ? 'selected' : ''); ?>>🚌 Transportasi</option>
                            <option value="teknologi"     <?php echo e(old('category') == 'teknologi'     ? 'selected' : ''); ?>>💻 Teknologi & IT</option>
                            <option value="olahraga"      <?php echo e(old('category') == 'olahraga'      ? 'selected' : ''); ?>>⚽ Olahraga</option>
                            <option value="ekstrakurikuler" <?php echo e(old('category') == 'ekstrakurikuler' ? 'selected' : ''); ?>>🎭 Ekstrakurikuler</option>
                        </optgroup>
                        <optgroup label="── Kesehatan & Konseling">
                            <option value="kesehatan"     <?php echo e(old('category') == 'kesehatan'     ? 'selected' : ''); ?>>🏥 Kesehatan</option>
                            <option value="konseling"     <?php echo e(old('category') == 'konseling'     ? 'selected' : ''); ?>>💬 Konseling / BK</option>
                        </optgroup>
                        <optgroup label="── Keuangan & Administrasi">
                            <option value="keuangan"      <?php echo e(old('category') == 'keuangan'      ? 'selected' : ''); ?>>💰 Keuangan</option>
                        </optgroup>
                        <optgroup label="── Lainnya">
                            <option value="saran"         <?php echo e(old('category') == 'saran'         ? 'selected' : ''); ?>>💡 Saran / Aspirasi</option>
                            <option value="lainnya"       <?php echo e(old('category') == 'lainnya'       ? 'selected' : ''); ?>>📝 Lainnya</option>
                        </optgroup>
                    </select>
                    <!-- Chevron icon -->
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                <?php $__errorArgs = ['category'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <p class="mt-1 text-sm text-danger-600"><?php echo e($message); ?></p>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <!-- Preview badge: shows selected category with icon -->
                <div id="category-preview" class="hidden mt-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-primary-100 text-primary-700">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        Kategori dipilih: <strong id="category-label"></strong>
                    </span>
                </div>
            </div>

            <!-- Attachment -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Lampiran (Opsional)</label>
                <div
                    class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:border-primary-300 transition-colors">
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
                <?php $__errorArgs = ['attachment'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-danger-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <!-- Anonymous Reporting Toggle -->
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                <label class="flex items-start cursor-pointer">
                    <input type="checkbox" name="is_anonymous" id="is_anonymous" value="1"
                        class="mt-1 w-5 h-5 text-amber-600 border-amber-300 rounded focus:ring-amber-500">
                    <div class="ml-3">
                        <span class="font-medium text-amber-800">🎭 Kirim sebagai Anonim</span>
                        <p class="text-sm text-amber-700 mt-1">Identitas Anda akan disembunyikan dari pihak perguruan tinggi.
                            Maksimal 2 laporan anonim per hari.</p>
                    </div>
                </label>
                <input type="hidden" name="device_fingerprint" id="device_fingerprint" value="">
                <?php $__errorArgs = ['is_anonymous'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <p class="text-sm text-red-600 mt-2"><?php echo e($message); ?></p>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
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
                        <p class="mt-1">Laporan Anda akan dianalisis secara otomatis untuk klasifikasi awal.</p>
                    </div>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end space-x-4 pt-4">
                <a href="<?php echo e(route('reports.index')); ?>" class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium"
                    id="cancel-btn">Batal</a>
                <button type="submit" id="submit-btn" class="btn-primary relative">
                    <!-- Normal State -->
                    <span id="btn-text" class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        Kirim Laporan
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
                        <span id="loading-text">Menganalisis dengan AI...</span>
                    </span>
                </button>
            </div>

            <!-- Full-screen Loading Overlay -->
            <div id="loading-overlay"
                class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center">
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-8 shadow-2xl max-w-sm w-full mx-4 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 relative">
                        <div class="absolute inset-0 border-4 border-purple-200 rounded-full"></div>
                        <div
                            class="absolute inset-0 border-4 border-purple-600 rounded-full border-t-transparent animate-spin">
                        </div>
                        <div
                            class="absolute inset-2 bg-gradient-to-br from-purple-500 to-primary-600 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">AI Sedang Bekerja ✨</h3>
                    <p id="ai-status" class="text-gray-600 dark:text-gray-400 text-sm">Menganalisis isi laporan...</p>
                    <div class="mt-4 flex justify-center gap-1">
                        <span class="w-2 h-2 bg-purple-500 rounded-full animate-bounce"
                            style="animation-delay: 0s"></span>
                        <span class="w-2 h-2 bg-purple-500 rounded-full animate-bounce"
                            style="animation-delay: 0.1s"></span>
                        <span class="w-2 h-2 bg-purple-500 rounded-full animate-bounce"
                            style="animation-delay: 0.2s"></span>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Form submit handler - show loading overlay
        document.getElementById('reportForm').addEventListener('submit', function (e) {
            const submitBtn = document.getElementById('submit-btn');
            const btnText = document.getElementById('btn-text');
            const btnLoading = document.getElementById('btn-loading');
            const overlay = document.getElementById('loading-overlay');
            const cancelBtn = document.getElementById('cancel-btn');
            const aiStatus = document.getElementById('ai-status');

            // Use setTimeout to allow the form submission to start before disabling UI
            setTimeout(() => {
                // Disable button and show loading
                submitBtn.disabled = true;
                cancelBtn.style.pointerEvents = 'none';
                cancelBtn.style.opacity = '0.5';
                btnText.classList.add('hidden');
                btnLoading.classList.remove('hidden');

                // Show fullscreen overlay
                overlay.classList.remove('hidden');

                // Animate status text
                const statuses = [
                    'Menganalisis isi laporan...',
                    'Menentukan kategori...',
                    'Menganalisis sentimen...',
                    'Menilai tingkat urgensi...',
                    'Hampir selesai...'
                ];
                let i = 0;
                const statusInterval = setInterval(() => {
                    i = (i + 1) % statuses.length;
                    if (aiStatus) aiStatus.textContent = statuses[i];
                }, 1500);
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

        // Category preview badge
        const categorySelect = document.getElementById('category');
        const categoryPreview = document.getElementById('category-preview');
        const categoryLabel = document.getElementById('category-label');

        if (categorySelect) {
            // Show badge on initial load if old value exists
            if (categorySelect.value) {
                const selectedOption = categorySelect.options[categorySelect.selectedIndex];
                categoryLabel.textContent = selectedOption.text;
                categoryPreview.classList.remove('hidden');
            }

            categorySelect.addEventListener('change', function () {
                if (this.value) {
                    const selectedOption = this.options[this.selectedIndex];
                    categoryLabel.textContent = selectedOption.text;
                    categoryPreview.classList.remove('hidden');
                    // Animate in
                    categoryPreview.style.opacity = '0';
                    categoryPreview.style.transform = 'translateY(-4px)';
                    requestAnimationFrame(() => {
                        categoryPreview.style.transition = 'all 0.2s ease';
                        categoryPreview.style.opacity = '1';
                        categoryPreview.style.transform = 'translateY(0)';
                    });
                } else {
                    categoryPreview.classList.add('hidden');
                }
            });
        }

        // File name display
        const fileInput = document.getElementById('attachment');
        const fileName = document.getElementById('fileName');
        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                fileName.textContent = this.files[0].name;
                fileName.classList.remove('hidden');
            }
        });

        // ===== Multi-Select Tag System for Accused Users =====
        const selectedAccused = new Map(); // id => {name, role}
        const searchInput = document.getElementById('accusedSearch');
        const dropdown = document.getElementById('accusedDropdown');
        const tagsContainer = document.getElementById('selectedTags');
        const hiddenInputs = document.getElementById('hiddenInputs');
        const container = document.getElementById('accusedContainer');

        if (searchInput && dropdown) {
            // Show dropdown on focus
            searchInput.addEventListener('focus', () => {
                dropdown.classList.remove('hidden');
                filterOptions('');
            });

            // Filter options on input
            searchInput.addEventListener('input', (e) => {
                filterOptions(e.target.value.toLowerCase());
            });

            // Click on option to select
            dropdown.addEventListener('click', (e) => {
                const option = e.target.closest('.accused-option');
                if (option) {
                    const id = option.dataset.id;
                    const name = option.dataset.name;
                    const role = option.dataset.role;

                    if (!selectedAccused.has(id)) {
                        addTag(id, name, role);
                    }
                    searchInput.value = '';
                    searchInput.focus();
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!container.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });

            // Handle keyboard navigation
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && searchInput.value === '' && selectedAccused.size > 0) {
                    // Remove last tag
                    const lastId = Array.from(selectedAccused.keys()).pop();
                    removeTag(lastId);
                }
            });
        }

        function filterOptions(query) {
            const options = dropdown.querySelectorAll('.accused-option');
            options.forEach(option => {
                const name = option.dataset.name.toLowerCase();
                const isSelected = selectedAccused.has(option.dataset.id);

                if (name.includes(query) && !isSelected) {
                    option.classList.remove('hidden');
                } else {
                    option.classList.add('hidden');
                }
            });
        }

        function addTag(id, name, role) {
            selectedAccused.set(id, { name, role });

            // Create tag element
            const tag = document.createElement('span');
            tag.className = 'inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium bg-primary-100 text-primary-700';
            tag.dataset.id = id;
            tag.innerHTML = `
                ${name}
                <button type="button" class="ml-1 hover:text-primary-900" onclick="removeTag('${id}')">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            `;
            tagsContainer.appendChild(tag);

            // Create hidden input
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'accused_user_ids[]';
            input.value = id;
            input.id = `accused_input_${id}`;
            hiddenInputs.appendChild(input);

            // Update dropdown visibility
            filterOptions(searchInput.value.toLowerCase());
        }

        function removeTag(id) {
            selectedAccused.delete(id);

            // Remove tag element
            const tag = tagsContainer.querySelector(`[data-id="${id}"]`);
            if (tag) tag.remove();

            // Remove hidden input
            const input = document.getElementById(`accused_input_${id}`);
            if (input) input.remove();

            // Update dropdown visibility
            filterOptions(searchInput.value.toLowerCase());
        }
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfa710ee477a7171fb238cadd060c5959)): ?>
<?php $attributes = $__attributesOriginalfa710ee477a7171fb238cadd060c5959; ?>
<?php unset($__attributesOriginalfa710ee477a7171fb238cadd060c5959); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfa710ee477a7171fb238cadd060c5959)): ?>
<?php $component = $__componentOriginalfa710ee477a7171fb238cadd060c5959; ?>
<?php unset($__componentOriginalfa710ee477a7171fb238cadd060c5959); ?>
<?php endif; ?><?php /**PATH D:\laragon\www\CoReport\resources\views/reports/create.blade.php ENDPATH**/ ?>