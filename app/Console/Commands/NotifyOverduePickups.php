<?php

namespace App\Console\Commands;

use App\Models\Pengambilan;
use App\Support\NotifikasiAdmin;
use Illuminate\Console\Command;

class NotifyOverduePickups extends Command
{
    protected $signature = 'pengambilan:ingatkan-terlambat';

    protected $description = 'Beri tahu admin tentang penjemputan yang belum dilakukan setelah dua jam';

    public function handle(): int
    {
        Pengambilan::with(['barang', 'petugas'])
            ->where('status', 'ditugaskan')
            ->where('perlu_pemeriksaan', false)
            ->whereNotNull('petugas_id')
            ->whereNotNull('ditugaskan_at')
            ->where('ditugaskan_at', '<=', now()->subHours(2))
            ->whereNull('terlambat_diberitahu_at')
            ->orderBy('id')
            ->chunkById(100, function ($daftar) {
                foreach ($daftar as $pengambilan) {
                    $terkunci = Pengambilan::whereKey($pengambilan->id)
                        ->where('status', 'ditugaskan')
                        ->where('perlu_pemeriksaan', false)
                        ->whereNotNull('petugas_id')
                        ->where('ditugaskan_at', '<=', now()->subHours(2))
                        ->whereNull('terlambat_diberitahu_at')
                        ->update(['terlambat_diberitahu_at' => now()]);

                    if (! $terkunci) {
                        continue;
                    }

                    NotifikasiAdmin::kirim(
                        'Penjemputan belum dilakukan',
                        'Petugas '.$pengambilan->petugas->name.' belum menjemput "'.$pengambilan->barang->judul.'" lebih dari 2 jam setelah menerima tugas.',
                        '/admin/pengiriman?tab=terlambat'
                    );
                }
            });

        return self::SUCCESS;
    }
}
