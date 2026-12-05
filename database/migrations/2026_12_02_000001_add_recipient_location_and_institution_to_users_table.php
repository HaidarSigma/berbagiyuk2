<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('desa_kelurahan')->nullable()->after('kecamatan');
            $table->string('nama_lembaga')->nullable()->after('jenis_penerima');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['desa_kelurahan', 'nama_lembaga']);
        });
    }
};
