<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->foreignId('ditugaskan_ke')->nullable()->after('pelapor_id')->constrained('users')->nullOnDelete();
            $table->index(['ditugaskan_ke', 'status'], 'laporan_masalah_ditugaskan_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropIndex('laporan_masalah_ditugaskan_status_index');
            $table->dropConstrainedForeignId('ditugaskan_ke');
        });
    }
};
