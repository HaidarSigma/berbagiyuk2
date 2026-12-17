<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $kolom = [
            'terlambat_diberitahu_at' => fn (Blueprint $table) => $table->timestamp('terlambat_diberitahu_at')->nullable(),
            'admin_dihubungi_at' => fn (Blueprint $table) => $table->timestamp('admin_dihubungi_at')->nullable(),
            'status_pengalihan' => fn (Blueprint $table) => $table->string('status_pengalihan', 20)->nullable(),
            'pengalihan_diminta_at' => fn (Blueprint $table) => $table->timestamp('pengalihan_diminta_at')->nullable(),
        ];

        foreach ($kolom as $nama => $tambah) {
            if (! Schema::hasColumn('pengambilans', $nama)) {
                Schema::table('pengambilans', $tambah);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pengambilans', function (Blueprint $table) {
            $table->dropColumn([
                'terlambat_diberitahu_at',
                'admin_dihubungi_at',
                'status_pengalihan',
                'pengalihan_diminta_at',
            ]);
        });
    }
};
