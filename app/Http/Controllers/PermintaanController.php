<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Support\NotifikasiAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermintaanController extends Controller
{
    const BATAS_AKTIF = 3;

    public function store(Request $r, Barang $barang)
    {
        abort_unless($r->user()->role === 'penerima', 403);
        $data = $r->validate(['pesan' => 'required|string|min:10|max:500']);

        $hasil = DB::transaction(function () use ($r, $barang, $data) {
            // Kunci barang agar dua pengajuan bersamaan tidak sama-sama berhasil.
            $barangTerkunci = Barang::whereKey($barang->id)->lockForUpdate()->first();
            if (! $barangTerkunci
                || $barangTerkunci->status !== 'tersedia'
                || $barangTerkunci->verifikasi !== 'disetujui'
                || $barangTerkunci->loadMissing('kategori')->sudahKedaluwarsa()) {
                return [false, 'Barang ini sudah tidak tersedia.'];
            }

            if ($barangTerkunci->donasi()->whereNotNull('kebutuhan_mendesak_id')->exists()
                || $barangTerkunci->kebutuhan_mendesak_item_id) {
                abort(404);
            }

            [$boleh, $alasan] = $barangTerkunci->statusPengajuan($r->user());
            if (! $boleh) return [false, $alasan];

            $aktif = Permintaan::where('penerima_id', $r->user()->id)
                ->whereIn('status', ['menunggu', 'disetujui']);
            if ((clone $aktif)->count() >= self::BATAS_AKTIF) {
                return [false, 'Kamu sudah memiliki '.self::BATAS_AKTIF.' permintaan aktif. Tunggu salah satunya selesai atau batalkan.'];
            }
            if ((clone $aktif)->where('barang_id', $barangTerkunci->id)->exists()) {
                return [false, 'Kamu sudah mengajukan permintaan untuk barang ini.'];
            }
            if (Permintaan::where('barang_id', $barangTerkunci->id)->where('status', 'menunggu')->exists()) {
                return [false, 'Barang sedang ditahan sementara karena ada permintaan yang menunggu verifikasi.'];
            }

            Permintaan::create([
                'barang_id' => $barangTerkunci->id,
                'penerima_id' => $r->user()->id,
                'pesan' => $data['pesan'],
            ]);

            return [true, $barangTerkunci->judul];
        });

        if (! $hasil[0]) {
            return back()->withErrors(['pesan' => $hasil[1]]);
        }

        NotifikasiAdmin::kirim(
            'Permintaan baru menunggu pemeriksaan',
            $r->user()->name.' meminta barang "'.$hasil[1].'".',
            '/admin/permintaan'
        );

        return redirect('/permintaan-saya')->with('sukses', [
            'judul' => 'Permintaan terkirim!',
            'pesan' => 'Barang disembunyikan sementara dari katalog saat admin memeriksa permintaanmu. Jika ditolak, dibatalkan, atau belum diperiksa dalam 24 jam, barang akan tersedia lagi.',
        ]);
    }

    public function saya()
    {
        abort_unless(auth()->user()->role === 'penerima', 403);
        return view('penerima.permintaan', [
            'permintaan' => Permintaan::with('barang.kategori', 'barang.fotos', 'barang.video', 'barang.donasi.kebutuhanMendesak', 'tugas.petugas', 'laporanMasalah')->where('penerima_id', auth()->id())->latest()->get(),
        ]);
    }

    public function batal(Request $request, Permintaan $permintaan)
    {
        $data = $request->validate([
            'alasan_batal' => 'required|string|min:5|max:500',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min' => 'Jelaskan alasan pembatalan minimal 5 karakter.',
            'alasan_batal.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $permintaan = DB::transaction(function () use ($permintaan, $data) {
            Barang::whereKey($permintaan->barang_id)->lockForUpdate()->first();
            $terkunci = Permintaan::whereKey($permintaan->id)->lockForUpdate()->first();
            abort_unless(
                $terkunci
                    && $terkunci->penerima_id === auth()->id()
                    && $terkunci->status === 'menunggu',
                403
            );
            $terkunci->update([
                'status' => 'dibatalkan',
                // Gunakan kolom alasan_tolak yang sudah ada agar tidak perlu menambah kolom baru.
                'alasan_tolak' => $data['alasan_batal'],
            ]);

            return $terkunci->load('barang', 'penerima');
        });

        LogAktivitas::catat(
            'permintaan_dibatalkan_penerima',
            'Permintaan #'.$permintaan->id.' untuk '.$permintaan->barang->judul.' | Alasan: '.$data['alasan_batal'],
            $permintaan->penerima_id
        );
        NotifikasiAdmin::kirim(
            'Permintaan dibatalkan penerima',
            $permintaan->penerima->name.' membatalkan permintaan "'.$permintaan->barang->judul.'". Alasan: '.$data['alasan_batal'],
            '/admin/log'
        );

        return back()->with('status', 'Permintaan dibatalkan. Alasanmu tersimpan dan barang kembali tersedia di katalog.');
    }
}
