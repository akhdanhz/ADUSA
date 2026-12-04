<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Smart Triage evaluation runs (ground truth vs prediction).
     */
    public function up(): void
    {
        Schema::create('triage_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('report_id')->constrained()->onDelete('cascade');
            $table->string('run_label', 100);
            $table->unsignedInteger('run_number');
            $table->enum('data_split', ['shot_pool', 'test']);
            $table->string('model_name', 100);
            $table->string('prompt_version', 50);
            $table->unsignedInteger('shot_count')->default(0);
            $table->enum('gt_category', ['fasilitas', 'akademik', 'sosial', 'keamanan', 'administrasi', 'aspirasi']);
            $table->string('gt_urgency', 20)->nullable();
            $table->string('gt_sentiment', 20)->nullable();
            $table->string('pred_category', 50)->nullable();
            $table->string('pred_urgency', 20)->nullable();
            $table->string('pred_sentiment', 20)->nullable();
            $table->boolean('is_valid_output')->default(false);
            $table->json('raw_response')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->unique(['report_id', 'run_label', 'run_number'], 'triage_evaluations_report_run_unique');
            $table->index(['tenant_id', 'run_label'], 'triage_evaluations_tenant_id_run_label_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triage_evaluations');
    }
};
