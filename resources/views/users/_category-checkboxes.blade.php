@php
    $selectedCategories = old('assigned_categories', isset($user) ? ($user->assigned_categories ?? []) : []);
    $selectedRole = old('role', isset($user) ? $user->role : '');
    $categoryLabels = [
        'fasilitas' => 'Fasilitas',
        'akademik' => 'Akademik',
        'sosial' => 'Sosial',
        'keamanan' => 'Keamanan',
        'administrasi' => 'Administrasi',
        'aspirasi' => 'Aspirasi',
    ];
@endphp

<div id="assigned-categories-wrapper" class="{{ $selectedRole === 'staff_tenant' ? '' : 'hidden' }} p-4 bg-gray-50 rounded-xl border border-gray-200">
    <label class="block text-sm font-medium text-gray-700 mb-2">
        Kategori Aduan yang Dikelola
    </label>
    <p class="text-xs text-gray-500 mb-3">
        Pilih kategori yang boleh dilihat dan ditangani pengelola ini. Kosongkan jika boleh mengakses semua kategori.
    </p>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
        @foreach($categoryLabels as $key => $label)
            <label class="flex items-center gap-2 p-2 bg-white border border-gray-200 rounded-lg cursor-pointer hover:border-primary-400">
                <input type="checkbox" name="assigned_categories[]" value="{{ $key }}"
                    {{ in_array($key, (array) $selectedCategories, true) ? 'checked' : '' }}
                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="text-sm text-gray-700">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    @error('assigned_categories')
        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
    @enderror
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('role');
        const wrapper = document.getElementById('assigned-categories-wrapper');
        if (!roleSelect || !wrapper) return;
        const toggle = () => wrapper.classList.toggle('hidden', roleSelect.value !== 'staff_tenant');
        roleSelect.addEventListener('change', toggle);
        toggle();
    });
</script>
