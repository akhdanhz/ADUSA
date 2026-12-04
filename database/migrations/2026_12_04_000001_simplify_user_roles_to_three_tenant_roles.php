<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')->where('role', 'staf_kemahasiswaan')->update(['role' => 'staff_tenant']);
        DB::table('users')->where('role', 'pimpinan')->update(['role' => 'admin_tenant']);
        DB::table('users')->where('role', 'dosen')->update(['role' => 'mahasiswa']);

        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin_tenant', 'staff_tenant', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'mahasiswa'");
        }

        DB::table('users')->where('role', 'staff_tenant')->update(['role' => 'staf_kemahasiswaan']);
    }
};
