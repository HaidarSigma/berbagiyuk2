<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->string('foto_path')->nullable()->after('pesan');
            $table->string('video_path')->nullable()->after('foto_path');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropColumn(['foto_path', 'video_path']);
        });
    }
};
