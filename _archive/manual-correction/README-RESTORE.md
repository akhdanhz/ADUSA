# Arsip Fitur Koreksi Manual Pengelola (`_archive/manual-correction`)

Fitur **Koreksi Manual** sentimen (`manual_sentiment`) dan kategori (`manual_category`) pada halaman detail aduan pengelola diarsipkan pada `2026-12-17`. Kolom database `manual_sentiment` dan `manual_category` pada tabel `reports` tetap dipertahankan agar data historis/analitik tetap aman.

## Langkah Restore (Mengaktifkan Kembali)

### 1. Kembalikan Route di `routes/web.php`
Tambahkan setelah route `reports.status`:
```php
Route::patch('/reports/{report}/classification', [\App\Http\Controllers\ReportController::class, 'updateClassification'])
    ->name('reports.classification');
```

### 2. Kembalikan Method di `app/Http/Controllers/ReportController.php`
Tambahkan setelah `updateStatus()`:
```php
/**
 * Update classification and/or category (manual correction - human-in-the-loop).
 */
public function updateClassification(Request $request, Report $report)
{
    $user = auth()->user();

    if (!$user->hasAnyRole(['admin_tenant', 'staff_tenant']) && !$user->isSuperAdmin()) {
        abort(403);
    }

    if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
        abort(403);
    }

    $validated = $request->validate([
        'manual_sentiment' => ['nullable', Rule::in(['positif', 'negatif', 'netral'])],
        'manual_category' => [
            'nullable',
            Rule::in(\App\Models\Report::CATEGORIES)
        ],
    ]);

    $updates = [];
    $messages = [];

    if (!empty($validated['manual_sentiment'])) {
        $updates['manual_sentiment'] = $validated['manual_sentiment'];
        $messages[] = 'Klasifikasi';
    }

    if (!empty($validated['manual_category'])) {
        $updates['manual_category'] = $validated['manual_category'];
        $messages[] = 'Kategori';
    }

    if (empty($updates)) {
        return back()->with('error', 'Tidak ada perubahan yang dilakukan.');
    }

    $report->update($updates);

    return back()->with('success', implode(' dan ', $messages) . ' berhasil dikoreksi.');
}
```

### 3. Kembalikan Tampilan & Form di `resources/views/reports/show.blade.php`
- Tambahkan kembali blok `@if($report->manual_sentiment)` di bawah badge `ai_sentiment`.
- Tambahkan kembali blok `@if($report->manual_category)` di bawah badge `ai_category`.
- Tambahkan kembali form `<form method="POST" action="{{ route('reports.classification', $report) }}">` untuk `admin_tenant`, `staff_tenant`, `super_admin` (lihat git commit pengarsipan untuk markup lengkap).

### 4. Kembalikan Ikon Penanda di `resources/views/reports/index.blade.php`
```blade
@if($report->manual_sentiment)
    <svg class="w-3 h-3 ml-1" fill="currentColor" viewBox="0 0 20 20" title="Dikoreksi manual">
        <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
    </svg>
@endif
```

### 5. Bersihkan Cache
```bash
php artisan route:clear && php artisan view:clear
```
