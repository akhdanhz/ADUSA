<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('case_lecturer_follow_ups');
        Schema::dropIfExists('case_lecturer_reports');
        Schema::dropIfExists('lecturer_cases');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore using _archive/lecturer-cases/README-RESTORE.md
    }
};
