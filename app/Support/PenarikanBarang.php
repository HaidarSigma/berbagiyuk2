<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Permintaan;
use App\Models\Tugas;
use App\Notifications\StatusDonasiBerubah;
use Illuminate\Support\Facades\DB;

class PenarikanBarang
{
    public function tarik(Barang $barang, string $alasan, string $sumber = 'admin'): bool
    {
        $hasil = DB::transaction(function () use ($barang, $alasan, $sumber) {
            $item = Barang::query()->whereKey($barang->id)->lockForUpdate()->first();
            if (! $item || in_array($item->status, ['ditarik', 'selesai'], true)) {
                return null;
            }

            $permintaan = Permintaan::with('penerima')
                ->where('barang_id', $item->id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->lockForUpdate()
                ->get();
            $penerima = [];
            $petugas = [];

            foreach ($permintaan as $ajuan) {
                $tugas = Tugas::where('permintaan_id', $ajuan->id)
                    ->whereIn('status', ['baru', 'ditugaskan'])
                    ->lockForUpdate()
                    ->first();

                if ($tugas?->petugas_id) {
                    $petugas[$tugas->petugas_id] = '/petugas/pengiriman';
                }
                $penerima[$ajuan->penerima_id] = [$ajuan->penerima, $ajuan->id];
                $ajuan->update([
                    'status' => $ajuan->status === 'menunggu' ? 'ditolak' : 'dibatalkan',
                    'alasan_tolak' => $alasan,
                ]);
                $tugas?->delete();
            }

            $pengambilan = Pengambilan::where('barang_id', $item->id)
                ->whereIn('status', ['baru', 'ditugaskan'])
                ->lockForUpdate()
                ->first();
            if ($pengambilan?->petugas_id) {
                $petugas[$pengambilan->petugas_id] ??= '/petugas/pengambilan';
            }
            $pengambilan?->delete();

            $item->update(['status' => 'ditarik', 'alasan_ditarik' => $alasan]);
            $item->loadMissing('kebutuhanMendesakItem.kebutuhanMendesak');
            $item->kebutuhanMendesakItem?->kebutuhanMendesak?->perbaruiStatusProgres();

            return [$item->fresh('user'), $penerima, $petugas, $sumber];
        });

        if (! $hasil) {
            return false;
        }

        [$item, $penerima, $petugas, $sumber] = $hasil;
        $judul = $sumber === 'kedaluwarsa' ? 'Barang tidak lagi layak disalurkan' : 'Donasi ditarik oleh admin';
        $pesan = "Barang '{$item->judul}' ditarik dari penyaluran. Alasan: {$alasan}";

        $item->user->notify(new StatusDonasiBerubah($judul, $pesan, '/barang-saya#barang-'.$item->id));
        foreach ($penerima as [$user, $permintaanId]) {
            $user->notify(new StatusDonasiBerubah(
                'Permintaan barang dibatalkan',
                "Permintaan untuk '{$item->judul}' dibatalkan karena barang ditarik. Alasan: {$alasan}",
                '/permintaan-saya#permintaan-'.$permintaanId
            ));
        }
        foreach ($petugas as $petugasId => $url) {
            $user = \App\Models\User::find($petugasId);
            $user?->notify(new StatusDonasiBerubah(
                'Tugas barang dibatalkan',
                "Tugas untuk '{$item->judul}' dihentikan karena barang ditarik.",
                $url
            ));
        }

        LogAktivitas::catat(
            $sumber === 'kedaluwarsa' ? 'barang_ditarik_kedaluwarsa' : 'barang_ditarik_admin',
            $item->judul.' | '.$alasan
        );

        if ($sumber === 'kedaluwarsa') {
            NotifikasiAdmin::kirim(
                'Makanan melewati batas konsumsi',
                "Barang '{$item->judul}' otomatis ditarik dari penyaluran. Alasan: {$alasan}",
                '/admin/barang/kelola?tab=ditarik'
            );
        }

        return true;
    }
}
