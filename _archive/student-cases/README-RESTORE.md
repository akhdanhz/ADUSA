# Arsip Fitur Penanganan Mahasiswa (`_archive/student-cases`)

Fitur **Penanganan Mahasiswa** (`student_cases`, `case_follow_ups`, `case_reports`) diarsipkan pada `2026-12-10` karena tidak diperlukan pada alur utama ADUSA.

## Daftar File yang Diarsipkan

| Lokasi Arsip | Lokasi Asli |
| --- | --- |
| `_archive/student-cases/app/Http/Controllers/StudentCaseController.php` | `app/Http/Controllers/StudentCaseController.php` |
| `_archive/student-cases/app/Models/StudentCase.php` | `app/Models/StudentCase.php` |
| `_archive/student-cases/app/Models/CaseFollowUp.php` | `app/Models/CaseFollowUp.php` |
| `_archive/student-cases/resources/views/student-cases/index.blade.php` | `resources/views/student-cases/index.blade.php` |
| `_archive/student-cases/resources/views/student-cases/show.blade.php` | `resources/views/student-cases/show.blade.php` |
| `_archive/student-cases/resources/views/student-cases/profile.blade.php` | `resources/views/student-cases/profile.blade.php` |
| `_archive/student-cases/resources/views/admin/student-cases.blade.php` | `resources/views/admin/student-cases.blade.php` |

## Langkah Restore (Mengaktifkan Kembali)

1. **Kembalikan file** dari `_archive/student-cases/` ke lokasi asli pada tabel di atas.
2. **Kembalikan relasi di `app/Models/Report.php`:**
   ```php
   public function studentCases(): BelongsToMany
   {
       return $this->belongsToMany(StudentCase::class, 'case_reports')
           ->withTimestamps();
   }

   public function cases(): BelongsToMany
   {
       return $this->studentCases();
   }
   ```
3. **Kembalikan route di `routes/web.php`:**
   - Grup tenant (`admin_tenant,staff_tenant`):
     ```php
     Route::middleware(RoleMiddleware::class . ':admin_tenant,staff_tenant')->prefix('student-cases')->group(function () {
         Route::get('/', [\App\Http\Controllers\StudentCaseController::class, 'index'])->name('student-cases.index');
         Route::post('/', [\App\Http\Controllers\StudentCaseController::class, 'store'])->name('student-cases.store');
         Route::get('/{studentCase}', [\App\Http\Controllers\StudentCaseController::class, 'show'])->name('student-cases.show');
         Route::patch('/{studentCase}', [\App\Http\Controllers\StudentCaseController::class, 'update'])->name('student-cases.update');
         Route::post('/{studentCase}/resolve', [\App\Http\Controllers\StudentCaseController::class, 'resolve'])->name('student-cases.resolve');
         Route::post('/{studentCase}/follow-ups', [\App\Http\Controllers\StudentCaseController::class, 'addFollowUp'])->name('student-cases.follow-ups.store');
         Route::post('/{studentCase}/link-report', [\App\Http\Controllers\StudentCaseController::class, 'linkReport'])->name('student-cases.link-report');
         Route::post('/{studentCase}/reassign', [\App\Http\Controllers\StudentCaseController::class, 'reassignCase'])->name('student-cases.reassign');
         Route::get('/student/{student}/profile', [\App\Http\Controllers\StudentCaseController::class, 'studentProfile'])->name('student-cases.student-profile');
     });
     ```
   - Route Super Admin (di dalam `prefix('admin')`):
     ```php
     Route::get('/student-cases', [\App\Http\Controllers\AdminController::class, 'allStudentCases'])->name('admin.student-cases');
     ```
4. **Kembalikan menu sidebar di `resources/views/layouts/app.blade.php`** (`student-cases.index` & `admin.student-cases`) serta statistik kasus di `AdminController.php`, `resources/views/admin/analytics.blade.php`, dan `resources/views/pdf/platform-report.blade.php` (lihat git commit pengarsipan).
5. **Kembalikan tabel database:**
   - Hapus atau rollback `database/migrations/2026_12_10_000002_drop_student_cases_tables.php`, lalu jalankan:
     ```bash
     php artisan migrate --path=database/migrations/2024_12_07_000002_create_student_cases_tables.php
     ```
6. **Bersihkan cache:**
   ```bash
   php artisan route:clear && php artisan view:clear
   ```
