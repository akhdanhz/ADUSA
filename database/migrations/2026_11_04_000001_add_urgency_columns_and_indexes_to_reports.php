<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Smart Triage urgency columns and multi-tenant indexes to reports.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->enum('ai_urgency', ['normal', 'high', 'critical'])->nullable()->after('ai_sentiment');
            $table->enum('manual_urgency', ['normal', 'high', 'critical'])->nullable()->after('manual_sentiment');

            $table->index(['tenant_id', 'status'], 'reports_tenant_id_status_index');
            $table->index('user_id', 'reports_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_tenant_id_status_index');
            $table->dropIndex('reports_user_id_index');
            $table->dropColumn(['ai_urgency', 'manual_urgency']);
        });
    }
};
