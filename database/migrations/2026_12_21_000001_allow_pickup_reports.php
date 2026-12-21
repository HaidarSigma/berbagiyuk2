<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->foreignId('pengambilan_id')->nullable()->after('permintaan_id')->constrained('pengambilans')->cascadeOnDelete();
        });

        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->foreignId('permintaan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pengambilan_id');
        });

        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->foreignId('permintaan_id')->nullable(false)->change();
        });
    }
};
