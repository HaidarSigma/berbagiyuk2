<?php

namespace App\Console\Commands;

use App\Models\Barang;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Notifications\StatusDonasiBerubah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LepaskanPermintaanKedaluwarsa extends Command
{
    protected $signature = 'permintaan:lepaskan-kedaluwarsa';

    protected $description = 'Akhiri permintaan yang belum diverifikasi dan lepaskan barang setelah 24 jam';

    public function handle(): int
    {
        $batas = now()->subHours(Permintaan::BATAS_JAM_TUNGGU);
        $jumlah = 0;

        Permintaan::query()
            ->where('status', 'menunggu')
            ->where('created_at', '<=', $batas)
            ->orderBy('id')
            ->chunkById(100, function ($calon) use ($batas, &$jumlah) {
                foreach ($calon as $item) {
                    $permintaan = DB::transaction(function () use ($item, $batas) {
                        Barang::whereKey($item->barang_id)->lockForUpdate()->first();
                        $terkunci = Permintaan::whereKey($item->id)
                            ->where('status', 'menunggu')
                            ->where('created_at', '<=', $batas)
                            ->lockForUpdate()
                            ->first();

                        if (! $terkunci) {
                            return null;
                        }

                        $terkunci->update([
                            'status' => 'ditolak',
                            'alasan_tolak' => 'Permintaan berakhir otomatis karena belum diperiksa dalam 24 jam. Barang tersedia kembali di katalog.',
                        ]);

                        return $terkunci->load('penerima', 'barang');
                    });

                    if (! $permintaan || ! $permintaan->penerima || ! $permintaan->barang) {
                        continue;
                    }

                    $permintaan->penerima->notify(new StatusDonasiBerubah(
                        'Permintaan berakhir',
                        "Permintaan untuk '{$permintaan->barang->judul}' belum diperiksa dalam 24 jam. Barang tersedia kembali di katalog; kamu boleh mengajukan lagi.",
                        '/permintaan-saya#permintaan-'.$permintaan->id
                    ));
                    LogAktivitas::catat(
                        'permintaan_kedaluwarsa',
                        $permintaan->barang->judul,
                        $permintaan->penerima_id
                    );
                    $jumlah++;
                }
            });

        $this->info("{$jumlah} permintaan kedaluwarsa diakhiri dan barangnya dilepaskan.");

        return self::SUCCESS;
    }
}
