<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Tugas;
use App\Notifications\StatusDonasiBerubah;
use App\Support\NotifikasiPetugas;

class AdminPermintaanController extends Controller
{
    public function index()
    {
        return view('admin.permintaan', [
            'permintaan' => Permintaan::with('barang.kategori', 'barang.fotos', 'barang.video', 'barang.donasi.kebutuhanMendesak', 'penerima')->where('status', 'menunggu')->latest()->get(),
            'pembatalanPerluDitinjau' => Permintaan::with('barang.kategori', 'barang.user', 'penerima', 'tugas.petugas')
                ->where('status', 'dibatalkan')
                ->whereHas('barang', fn ($q) => $q->where('status', 'diproses'))
                ->whereHas('tugas', fn ($q) => $q->where('status', 'baru'))
                ->latest('updated_at')->get(),
        ]);
    }

    public function kembalikanBarangKeKatalog(Permintaan $permintaan)
    {
        $barang = DB::transaction(function () use ($permintaan) {
            $terkunci = Permintaan::whereKey($permintaan->id)->lockForUpdate()->firstOrFail();
            $barang = Barang::whereKey($terkunci->barang_id)->lockForUpdate()->firstOrFail();
            $tugas = Tugas::where('permintaan_id', $terkunci->id)->lockForUpdate()->first();

            abort_unless(
                $terkunci->status === 'dibatalkan'
                    && $barang->status === 'diproses'
                    && $barang->verifikasi === 'disetujui'
                    && $tugas && $tugas->status === 'baru'
                    && ! Permintaan::where('barang_id', $barang->id)->whereIn('status', ['menunggu', 'disetujui'])->exists(),
                404
            );

            $barang->update(['status' => 'tersedia']);

            return $barang->fresh('user');
        });

        $barang->user->notify(new StatusDonasiBerubah(
            'Barang tersedia kembali',
            'Permintaan untuk "'.$barang->judul.'" dibatalkan penerima. Admin memastikan barang sudah kembali ke posko dan layak dibagikan; barang kini tersedia kembali di katalog.',
            '/barang-saya#barang-'.$barang->id
        ));
        LogAktivitas::catat('barang_dikembalikan_ke_katalog_setelah_pembatalan', $barang->judul.' | Permintaan #'.$permintaan->id);

        return back()->with('status', 'Barang dikembalikan ke katalog setelah pemeriksaan.');
    }

    public function setujui(Permintaan $permintaan)
    {
        $hasil = DB::transaction(function () use ($permintaan) {
            // Kunci baris barang dan permintaan: persetujuan lain yang bersamaan harus menunggu
            $barang = Barang::lockForUpdate()->find($permintaan->barang_id);
            $p      = Permintaan::lockForUpdate()->find($permintaan->id);

            if (! $barang || $p->status !== 'menunggu' || $barang->status !== 'tersedia'
                || $barang->loadMissing('kategori')->sudahKedaluwarsa()) {
                return false;
            }

            $p->update(['status' => 'disetujui', 'alasan_tolak' => null]);
            $barang->update(['status' => 'diproses']);
            $p->loadMissing('penerima');
            $p->penerima->notify(new StatusDonasiBerubah(
                'Permintaan disetujui',
                "Permintaan untuk '{$barang->judul}' disetujui. Petugas akan mengantar barang.",
                '/permintaan-saya#permintaan-'.$p->id
            ));

            Tugas::create([
            'permintaan_id' => $p->id,
            'kode_serah'    => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
     ]);

            $permintaanLain = Permintaan::with('penerima')->where('barang_id', $barang->id)
                ->where('status', 'menunggu')->where('id', '!=', $p->id)
                ->get();
            foreach ($permintaanLain as $permintaanDitolak) {
                $permintaanDitolak->update(['status' => 'ditolak', 'alasan_tolak' => 'Barang sudah diberikan kepada penerima lain.']);
                $permintaanDitolak->penerima->notify(new StatusDonasiBerubah(
                    'Permintaan tidak disetujui',
                    "Barang '{$barang->judul}' sudah diberikan kepada penerima lain.",
                    '/permintaan-saya#permintaan-'.$permintaanDitolak->id
                ));
            }

            return [$barang->judul, $p->penerima->name];
        });

        if (! $hasil) {
            return back()->with('status', 'Permintaan ini sudah tidak bisa diproses.');
        }

        LogAktivitas::catat('permintaan_disetujui', $hasil[0].' | '.$hasil[1]);
        NotifikasiPetugas::kirim(
            'Pengiriman baru tersedia',
            "Barang '{$hasil[0]}' siap diantar. Buka daftar pengiriman untuk mengambil tugas.",
            '/petugas/pengiriman'
        );

        return back()->with('status', "Permintaan {$hasil[1]} untuk '{$hasil[0]}' disetujui.");
    }

    public function tolak(Request $r, Permintaan $permintaan)
    {
        $data = $r->validate(['alasan_tolak' => 'required|string|max:500']);

        $permintaan = DB::transaction(function () use ($permintaan, $data) {
            Barang::lockForUpdate()->find($permintaan->barang_id);
            $terkunci = Permintaan::lockForUpdate()->find($permintaan->id);
            abort_unless($terkunci && $terkunci->status === 'menunggu', 403);

            $terkunci->update(['status' => 'ditolak', 'alasan_tolak' => $data['alasan_tolak']]);
            return $terkunci->load('penerima', 'barang');
        });

        $permintaan->penerima->notify(new StatusDonasiBerubah(
            'Permintaan tidak disetujui',
            "Permintaan untuk '{$permintaan->barang->judul}' tidak disetujui. Buka Permintaan Saya untuk melihat alasannya.",
            '/permintaan-saya#permintaan-'.$permintaan->id
        ));
        LogAktivitas::catat('permintaan_ditolak', $permintaan->barang->judul.' | '.$data['alasan_tolak']);

        return back()->with('status', 'Permintaan ditolak. Barang kembali tersedia di katalog.');
    }
}
