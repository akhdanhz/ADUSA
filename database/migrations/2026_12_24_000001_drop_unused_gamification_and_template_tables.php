<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('user_points');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('report_templates');

        if (Schema::hasTable('users')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('users', 'total_points') ? 'total_points' : null,
                Schema::hasColumn('users', 'current_streak') ? 'current_streak' : null,
                Schema::hasColumn('users', 'last_activity_date') ? 'last_activity_date' : null,
            ]));

            if (!empty($columns)) {
                Schema::table('users', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }

    public function down(): void
    {
        // Restore using _archive/gamification/README-RESTORE.md and _archive/report-templates/README-RESTORE.md
    }
};
