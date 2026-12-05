<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->string('foto_tindak_lanjut_path')->nullable()->after('video_path');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropColumn('foto_tindak_lanjut_path');
        });
    }
};
