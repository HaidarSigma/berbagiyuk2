<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'perkiraan_tiba_mulai_at' => fn (Blueprint $table) => $table->timestamp('perkiraan_tiba_mulai_at')->nullable(),
            'perkiraan_tiba_sampai_at' => fn (Blueprint $table) => $table->timestamp('perkiraan_tiba_sampai_at')->nullable(),
        ] as $nama => $tambah) {
            if (! Schema::hasColumn('tugas', $nama)) {
                Schema::table('tugas', $tambah);
            }
        }
    }

    public function down(): void
    {
        $hapus = array_values(array_filter([
            'perkiraan_tiba_mulai_at', 'perkiraan_tiba_sampai_at',
        ], fn ($nama) => Schema::hasColumn('tugas', $nama)));

        if ($hapus) {
            Schema::table('tugas', fn (Blueprint $table) => $table->dropColumn($hapus));
        }
    }
};
