<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Make student_id nullable in student_cases and lecturer_id nullable in lecturer_cases
     * Cases are now created with reports, not with a specific person
     */
    public function up(): void
    {
        // Make student_id nullable in student_cases
        Schema::table('student_cases', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->change();
        });

        // Make lecturer_id nullable in lecturer_cases
        Schema::table('lecturer_cases', function (Blueprint $table) {
            $table->foreignId('lecturer_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Note: Reversing may fail if there are null values
        Schema::table('student_cases', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable(false)->change();
        });

        Schema::table('lecturer_cases', function (Blueprint $table) {
            $table->foreignId('lecturer_id')->nullable(false)->change();
        });
    }
};
