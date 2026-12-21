# Arsip Konfigurasi Gemini 4 Hydrogen (`_archive/gemini-4-hydrogen`)

Snapshot konfigurasi **`gemini-4-hydrogen`** (`thinkingLevel: low`, `maxOutputTokens: 32768`, tanpa `temperature`) diarsipkan pada `2026-12-22` saat dialihkan sementara ke `gemini-3-flash-preview` akibat spike `HTTP 503`.

## Daftar File Arsip

| Lokasi Arsip | Lokasi Asli |
| --- | --- |
| `_archive/gemini-4-hydrogen/app/Services/GeminiService.php` | `app/Services/GeminiService.php` |
| `_archive/gemini-4-hydrogen/app/Services/SentimentAnalysisService.php` | `app/Services/SentimentAnalysisService.php` |
| `_archive/gemini-4-hydrogen/config/services.php` | `config/services.php` |

## Cara Kembali ke Gemini 4 Hydrogen

### Opsi A — Cepat (Cukup Ubah `.env`)
Karena kode sudah kompatibel penuh dengan Gemini 4 (`thinkingLevel`, tanpa `temperature`, `maxOutputTokens: 32768`), cukup ubah `.env`:
```env
GEMINI_MODEL=gemini-4-hydrogen
GEMINI_THINKING_LEVEL=low
```
Lalu jalankan:
```bash
php artisan config:clear && php artisan config:cache
```
*(Di VPS jalankan juga `systemctl reload php8.4-fpm`.)*

### Opsi B — Restore Penuh File Arsip
Salin kembali ketiga file dari `_archive/gemini-4-hydrogen/` ke lokasi aslinya pada tabel di atas, lalu jalankan `php artisan config:clear && php artisan config:cache`.
