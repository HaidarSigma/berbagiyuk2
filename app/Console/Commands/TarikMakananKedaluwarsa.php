<?php

namespace App\Console\Commands;

use App\Models\Barang;
use App\Support\PenarikanBarang;
use Illuminate\Console\Command;

class TarikMakananKedaluwarsa extends Command
{
    protected $signature = 'barang:tarik-makanan-kedaluwarsa';

    protected $description = 'Tarik otomatis makanan yang melewati batas konsumsi dan beri tahu admin';

    public function handle(PenarikanBarang $penarikan): int
    {
        $jumlah = 0;

        Barang::query()
            ->whereNotIn('status', ['ditarik', 'selesai'])
            ->whereHas('kategori', fn ($query) => $query->where('nama', 'Makanan & Minuman'))
            ->where(function ($query) {
                $query->whereNull('tanggal_kedaluwarsa')
                    ->orWhereDate('tanggal_kedaluwarsa', '<', today());
            })
            ->chunkById(100, function ($barang) use ($penarikan, &$jumlah) {
                foreach ($barang as $item) {
                    $batas = $item->tanggal_kedaluwarsa
                        ? $item->tanggal_kedaluwarsa->format('d/m/Y')
                        : 'belum diisi';
                    if ($penarikan->tarik($item, 'Batas konsumsi terlewati atau belum diisi ('.$batas.').', 'kedaluwarsa')) {
                        $jumlah++;
                    }
                }
            });

        $this->info("{$jumlah} makanan ditarik dari penyaluran dan dilaporkan ke admin.");

        return self::SUCCESS;
    }
}
