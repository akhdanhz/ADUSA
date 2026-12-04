# Panduan Restore Fitur Kasus Dosen (`lecturer-cases`)

Folder `_archive/lecturer-cases/` menyimpan file fitur penanganan kasus dosen (`lecturer_cases`, `case_lecturer_reports`, `case_lecturer_follow_ups`) dan raport dosen PDF.

## File yang Diarsipkan
- `controllers/LecturerCaseController.php` -> `app/Http/Controllers/LecturerCaseController.php`
- `models/LecturerCase.php` -> `app/Models/LecturerCase.php`
- `models/CaseLecturerFollowUp.php` -> `app/Models/CaseLecturerFollowUp.php`
- `views/lecturer-cases/*` -> `resources/views/lecturer-cases/`
- `views/pdf/lecturer-report-card.blade.php` -> `resources/views/pdf/lecturer-report-card.blade.php`

## Cara Restore
1. Salin file di atas ke lokasi semula.
2. Hapus `database/migrations/2026_12_04_000002_drop_lecturer_cases_tables.php` lalu jalankan `php artisan migrate` (atau buat ulang tabel `lecturer_cases`, `case_lecturer_reports`, `case_lecturer_follow_ups` dari `2024_12_08_030000_rename_roles_and_create_lecturer_cases.php`).
3. Tambahkan kembali route `lecturer-cases` dan `pdf.lecturer` di `routes/web.php`, relasi `lecturerCases()` di `app/Models/Report.php`, `lecturerReportCard()` di `PdfExportController.php`, dan menu di `resources/views/layouts/app.blade.php`.
