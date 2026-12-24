# Arsip Pilihan Kategori Manual di Formulir Aduan (`_archive/manual-category-input`)

Pilihan kategori manual pada formulir buat aduan mahasiswa (`resources/views/reports/create.blade.php`) diarsipkan pada `2026-12-24`. Kategori aduan sekarang ditentukan otomatis oleh AI Smart Triage (`$useAiCategory = true`).

## Langkah Restore
1. Di `resources/views/reports/create.blade.php`, kembalikan dropdown `<select id="category" name="category">` (6 kategori + opsi kosong) dan script `#category-preview`.
2. Di `app/Http/Controllers/ReportController.php` (`store()`), terima `'category' => ['nullable', Rule::in(\App\Models\Report::CATEGORIES)]` dan kirim `$userCategory === null` ke `AnalyzeReportWithAi::dispatchAfterResponse()`.
