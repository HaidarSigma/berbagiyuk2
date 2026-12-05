<?php

namespace App\Console\Commands;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class NonaktifkanDonaturTidakAktif extends Command
{
    protected $signature = 'akun:nonaktifkan-donatur-tidak-aktif';

    protected $description = 'Nonaktifkan akun donatur yang tidak mengirim barang donasi selama satu tahun';

    public function handle(): int
    {
        $batasWaktu = now()->subYear();
        $alasan = 'Dinonaktifkan otomatis karena tidak ada barang donasi yang dikirim selama satu tahun.';
        $jumlah = 0;

        User::query()
            ->where('role', 'donatur')
            ->where('aktif', true)
            ->where('created_at', '<=', $batasWaktu)
            ->whereDoesntHave('barangs', fn (Builder $barang) => $barang->where('created_at', '>', $batasWaktu))
            ->whereDoesntHave('barangs', fn (Builder $barang) => $barang
                ->whereIn('verifikasi', ['menunggu', 'disetujui'])
                ->whereIn('status', ['menunggu_ambil', 'tersedia', 'diproses']))
            ->chunkById(100, function ($donatur) use (&$jumlah, $alasan) {
                foreach ($donatur as $user) {
                    $user->forceFill([
                        'aktif' => false,
                        'alasan_nonaktif' => $alasan,
                    ])->save();

                    LogAktivitas::catat('akun_dinonaktifkan_otomatis', $user->email.' | '.$alasan);
                    $jumlah++;
                }
            });

        $this->info("{$jumlah} akun donatur dinonaktifkan otomatis.");

        return self::SUCCESS;
    }
}
