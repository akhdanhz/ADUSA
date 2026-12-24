# Arsip Fitur Gamifikasi / Ranking / Badge (`_archive/gamification`)

Fitur **Gamifikasi** (`leaderboard`, `badges`, `user_badges`, `user_points`, poin & streak pada `users`) diarsipkan pada `2026-12-24`.

## Daftar File yang Diarsipkan

| Lokasi Arsip | Lokasi Asli |
| --- | --- |
| `_archive/gamification/app/Http/Controllers/LeaderboardController.php` | `app/Http/Controllers/LeaderboardController.php` |
| `_archive/gamification/app/Services/GamificationService.php` | `app/Services/GamificationService.php` |
| `_archive/gamification/app/Models/Badge.php` | `app/Models/Badge.php` |
| `_archive/gamification/app/Models/UserPoint.php` | `app/Models/UserPoint.php` |
| `_archive/gamification/resources/views/leaderboard/index.blade.php` | `resources/views/leaderboard/index.blade.php` |

## Langkah Restore
1. Kembalikan seluruh file ke lokasi aslinya.
2. Kembalikan route di `routes/web.php`:
   ```php
   Route::get('/leaderboard', [\App\Http\Controllers\LeaderboardController::class, 'index'])->name('leaderboard.index');
   ```
3. Kembalikan kolom & relasi pada `app/Models/User.php` (`total_points`, `current_streak`, `last_activity_date`, `badges()`, `points()`).
4. Kembalikan pemanggilan `GamificationService::awardPoints()` di `app/Http/Controllers/ReportController.php`.
5. Hapus/rollback migration `2026_12_24_000001_drop_unused_gamification_and_template_tables.php`, lalu jalankan `php artisan migrate --path=database/migrations/2026_01_11_131500_create_gamification_tables.php`.
