<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $kolom = [
            'foto_serah_tambahan' => fn (Blueprint $table) => $table->json('foto_serah_tambahan')->nullable(),
            'status_bukti_serah' => fn (Blueprint $table) => $table->string('status_bukti_serah', 30)->default('disetujui'),
            'alasan_foto_serah_ulang' => fn (Blueprint $table) => $table->text('alasan_foto_serah_ulang')->nullable(),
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
            'foto_serah_tambahan', 'status_bukti_serah', 'alasan_foto_serah_ulang',
        ], fn ($nama) => Schema::hasColumn('tugas', $nama)));

        if ($hapus) {
            Schema::table('tugas', fn (Blueprint $table) => $table->dropColumn($hapus));
        }
    }
};
