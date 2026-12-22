<?php

namespace App\Console\Commands;

use App\Models\Pengambilan;
use App\Support\NotifikasiAdmin;
use Illuminate\Console\Command;

class NotifyOverduePickups extends Command
{
    protected $signature = 'pengambilan:ingatkan-terlambat';

    protected $description = 'Beri tahu admin ketika jadwal penjemputan petugas terlewati';

    public function handle(): int
    {
        Pengambilan::with(['barang', 'petugas'])
            ->where('status', 'ditugaskan')
            ->where('perlu_pemeriksaan', false)
            ->whereNotNull('petugas_id')
            ->whereNotNull('rencana_ambil_at')
            ->where('rencana_ambil_at', '<=', now())
            ->whereNull('terlambat_diberitahu_at')
            ->orderBy('id')
            ->chunkById(100, function ($daftar) {
                foreach ($daftar as $pengambilan) {
                    $terkunci = Pengambilan::whereKey($pengambilan->id)
                        ->where('status', 'ditugaskan')
                        ->where('perlu_pemeriksaan', false)
                        ->whereNotNull('petugas_id')
                        ->whereNotNull('rencana_ambil_at')
                        ->where('rencana_ambil_at', '<=', now())
                        ->whereNull('terlambat_diberitahu_at')
                        ->update(['terlambat_diberitahu_at' => now()]);

                    if (! $terkunci) {
                        continue;
                    }

                    NotifikasiAdmin::kirim(
                        'Jadwal penjemputan terlewati',
                        'Jadwal petugas '.$pengambilan->petugas->name.' untuk menjemput "'.$pengambilan->barang->judul.'" sudah lewat, tetapi barang belum dijemput.',
                        '/admin/pengiriman?tab=terlambat'
                    );
                }
            });

        return self::SUCCESS;
    }
}
