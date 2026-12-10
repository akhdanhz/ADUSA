<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('qr_codes');
    }

    public function down(): void
    {
        // Restore using 2026_01_18_080200_create_qr_codes_table.php (see _archive/qr-codes/README-RESTORE.md)
    }
};
