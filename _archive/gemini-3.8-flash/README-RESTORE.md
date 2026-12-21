# Arsip Konfigurasi Gemini 3.8 Flash (`_archive/gemini-3.8-flash`)

Snapshot konfigurasi `gemini-3.8-flash` (dengan parameter `temperature: 0` dan `maxOutputTokens: 2048`) ini diarsipkan pada `2026-12-21` sebelum upgrade ke **`gemini-4-hydrogen`** (`thinkingLevel: low`).

## Daftar File Arsip

| Lokasi Arsip | Lokasi Asli |
| --- | --- |
| `_archive/gemini-3.8-flash/app/Services/GeminiService.php` | `app/Services/GeminiService.php` |
| `_archive/gemini-3.8-flash/app/Services/SentimentAnalysisService.php` | `app/Services/SentimentAnalysisService.php` |
| `_archive/gemini-3.8-flash/config/services.php` | `config/services.php` |

## Cara Kembali ke Gemini 3.8 Flash

### Opsi A — Cepat (Cukup Ubah `.env`, tetap pakai `thinkingLevel: low`)
`gemini-3.8-flash` juga mendukung `thinkingLevel` (`low`, `medium`, `high`). Cukup ubah di `.env`:
```env
GEMINI_MODEL=gemini-3.8-flash
GEMINI_THINKING_LEVEL=low
```
Lalu jalankan:
```bash
php artisan config:clear && php artisan config:cache
```

### Opsi B — Restore Penuh File Lama (termasuk `temperature: 0`)
1. Salin kembali ketiga file dari `_archive/gemini-3.8-flash/` ke lokasi aslinya pada tabel di atas.
2. Pastikan `.env` berisi:
   ```env
   GEMINI_MODEL=gemini-3.8-flash
   ```
3. Jalankan:
   ```bash
   php artisan config:clear && php artisan config:cache
   ```
   *(Di VPS jalankan juga `systemctl reload php8.4-fpm`.)*
