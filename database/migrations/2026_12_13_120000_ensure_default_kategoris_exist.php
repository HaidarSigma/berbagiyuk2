<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([
            'Pakaian',
            'Buku & Alat Tulis',
            'Furnitur',
            'Perlengkapan Rumah',
            'Perlengkapan Sekolah',
            'Elektronik',
            'Makanan & Minuman',
            'Lainnya',
        ] as $nama) {
            $exists = DB::table('kategoris')->where('nama', $nama)->exists();

            if ($exists) {
                continue;
            }

            DB::table('kategoris')->insert([
                'nama' => $nama,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Keep category rows: existing barang may refer to them.
    }
};
