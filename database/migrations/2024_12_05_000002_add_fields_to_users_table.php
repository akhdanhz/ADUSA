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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->onDelete('cascade');
            $table->string('username', 30)->unique()->after('email');
            $table->enum('role', [
                'super_admin',
                'admin_tenant', 
                'pimpinan',
                'staf_kemahasiswaan',
                'dosen',
                'mahasiswa'
            ])->default('mahasiswa')->after('username');
            $table->string('identity_number', 20)->nullable()->after('role'); // NIP for lecturers, NIM for students
            $table->string('phone', 20)->nullable()->after('identity_number');
            $table->integer('failed_login_attempts')->default(0)->after('remember_token');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn([
                'tenant_id',
                'username',
                'role',
                'identity_number',
                'phone',
                'failed_login_attempts',
                'locked_until'
            ]);
        });
    }
};
