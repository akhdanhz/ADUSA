# Arsip Model ReportTemplate (`_archive/report-templates`)

Model `app/Models/ReportTemplate.php` diarsipkan pada `2026-12-24` karena tabel `report_templates` tidak dipakai di aplikasi aktif.

## Langkah Restore
1. Kembalikan `_archive/report-templates/app/Models/ReportTemplate.php` ke `app/Models/ReportTemplate.php`.
2. Jalankan `php artisan migrate --path=database/migrations/2026_01_17_233300_drop_report_templates_table.php` untuk membuat ulang tabel.
