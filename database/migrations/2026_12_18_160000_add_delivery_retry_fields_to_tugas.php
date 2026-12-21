<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $kolom = [
            'pengantaran_perlu_ditinjau' => fn (Blueprint $table) => $table->boolean('pengantaran_perlu_ditinjau')->default(false),
            'alasan_pengantaran_gagal' => fn (Blueprint $table) => $table->string('alasan_pengantaran_gagal', 500)->nullable(),
            'pengantaran_dilaporkan_at' => fn (Blueprint $table) => $table->timestamp('pengantaran_dilaporkan_at')->nullable(),
            'usulan_jadwal_ulang_at' => fn (Blueprint $table) => $table->timestamp('usulan_jadwal_ulang_at')->nullable(),
            'jadwal_ulang_at' => fn (Blueprint $table) => $table->timestamp('jadwal_ulang_at')->nullable(),
        ];

        foreach ($kolom as $nama => $tambah) {
            if (! Schema::hasColumn('tugas', $nama)) {
                Schema::table('tugas', $tambah);
            }
        }
    }

    public function down(): void
    {
        $hapus = array_values(array_filter([
            'pengantaran_perlu_ditinjau',
            'alasan_pengantaran_gagal',
            'pengantaran_dilaporkan_at',
            'usulan_jadwal_ulang_at',
            'jadwal_ulang_at',
        ], fn ($nama) => Schema::hasColumn('tugas', $nama)));

        if ($hapus) {
            Schema::table('tugas', fn (Blueprint $table) => $table->dropColumn($hapus));
        }
    }
};
