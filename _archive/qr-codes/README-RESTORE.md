# Arsip Fitur QR Code (`_archive/qr-codes`)

Fitur **QR Code** (pembuatan QR lokasi aduan & scan publik `/q/{code}`) diarsipkan pada `2026-12-10` karena tidak diperlukan pada alur utama ADUSA.

## Daftar File yang Diarsipkan

| Lokasi Arsip | Lokasi Asli |
| --- | --- |
| `_archive/qr-codes/app/Http/Controllers/QrCodeController.php` | `app/Http/Controllers/QrCodeController.php` |
| `_archive/qr-codes/app/Models/QrCode.php` | `app/Models/QrCode.php` |
| `_archive/qr-codes/resources/views/settings/qr-codes/index.blade.php` | `resources/views/settings/qr-codes/index.blade.php` |
| `_archive/qr-codes/resources/views/settings/qr-codes/print.blade.php` | `resources/views/settings/qr-codes/print.blade.php` |

## Langkah Restore (Mengaktifkan Kembali)

1. **Kembalikan file** dari `_archive/qr-codes/` ke lokasi asli pada tabel di atas.
2. **Kembalikan route di `routes/web.php`:**
   - Route publik (setelah route `/`):
     ```php
     // Quick Report QR Scan
     Route::get('/q/{code}', [\App\Http\Controllers\QrCodeController::class, 'handle'])->name('qr.scan');
     ```
   - Route admin tenant (di dalam grup `prefix('settings')`):
     ```php
     // QR Code Settings
     Route::get('/qr-codes', [\App\Http\Controllers\QrCodeController::class, 'index'])->name('settings.qr-codes.index');
     Route::post('/qr-codes', [\App\Http\Controllers\QrCodeController::class, 'store'])->name('settings.qr-codes.store');
     Route::get('/qr-codes/{qrCode}/print', [\App\Http\Controllers\QrCodeController::class, 'show'])->name('settings.qr-codes.show');
     Route::delete('/qr-codes/{qrCode}', [\App\Http\Controllers\QrCodeController::class, 'destroy'])->name('settings.qr-codes.destroy');
     ```
3. **Kembalikan menu sidebar di `resources/views/layouts/app.blade.php`** (di bawah menu `Auto-Assignment`):
   ```blade
   <a href="{{ route('settings.qr-codes.index') }}" class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-800 hover:text-white rounded-lg transition-colors {{ request()->routeIs('settings.qr-codes*') ? 'bg-gray-800 text-white' : '' }}">
       <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4m0 1a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z M14 4m0 1a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z M4 14m0 1a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z M14 17h6 M17 14v6"/>
       </svg>
       QR Codes
   </a>
   ```
4. **Kembalikan tabel database `qr_codes`:**
   - Hapus atau rollback migration `database/migrations/2026_12_10_000001_drop_qr_codes_table.php`, lalu jalankan:
     ```bash
     php artisan migrate --path=database/migrations/2026_01_18_080200_create_qr_codes_table.php
     ```
5. **Bersihkan cache:**
   ```bash
   php artisan route:clear && php artisan view:clear
   ```
