<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('report_comments') && !Schema::hasColumn('report_comments', 'attachment_path')) {
            Schema::table('report_comments', function (Blueprint $table) {
                $table->string('attachment_path')->nullable()->after('content');
            });
        }

        if (Schema::hasTable('case_follow_ups') && !Schema::hasColumn('case_follow_ups', 'attachment_path')) {
            Schema::table('case_follow_ups', function (Blueprint $table) {
                $table->string('attachment_path')->nullable()->after('action_taken');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('report_comments') && Schema::hasColumn('report_comments', 'attachment_path')) {
            Schema::table('report_comments', function (Blueprint $table) {
                $table->dropColumn('attachment_path');
            });
        }

        if (Schema::hasTable('case_follow_ups') && Schema::hasColumn('case_follow_ups', 'attachment_path')) {
            Schema::table('case_follow_ups', function (Blueprint $table) {
                $table->dropColumn('attachment_path');
            });
        }
    }
};

