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
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('promotion_usages');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_packages');

        if (Schema::hasTable('tenants')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('tenants', 'subscription_status') ? 'subscription_status' : null,
                Schema::hasColumn('tenants', 'trial_ends_at') ? 'trial_ends_at' : null,
                Schema::hasColumn('tenants', 'has_used_trial') ? 'has_used_trial' : null,
                Schema::hasColumn('tenants', 'trial_used_at') ? 'trial_used_at' : null,
            ]));

            if (!empty($columns)) {
                Schema::table('tenants', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore using _archive/billing-subscription/migrations/ and README-RESTORE.md
    }
};
