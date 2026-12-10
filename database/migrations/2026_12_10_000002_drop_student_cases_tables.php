<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('case_reports');
        Schema::dropIfExists('case_follow_ups');
        Schema::dropIfExists('student_cases');
    }

    public function down(): void
    {
        // Restore using 2024_12_07_000002_create_student_cases_tables.php (see _archive/student-cases/README-RESTORE.md)
    }
};
