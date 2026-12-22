<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengambilans', 'jumlah_ditemukan')) {
            Schema::table('pengambilans', function (Blueprint $table) {
                $table->decimal('jumlah_ditemukan', 10, 2)->nullable()->after('diambil_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengambilans', 'jumlah_ditemukan')) {
            Schema::table('pengambilans', function (Blueprint $table) {
                $table->dropColumn('jumlah_ditemukan');
            });
        }
    }
};
