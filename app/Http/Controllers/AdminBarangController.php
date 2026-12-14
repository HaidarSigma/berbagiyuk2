<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMedia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Pengambilan;
use App\Models\LogAktivitas;
use App\Models\LaporanMasalah;
use App\Notifications\StatusDonasiBerubah;
use App\Support\NotifikasiPetugas;
use App\Support\PeriodeGrafik;

class AdminBarangController extends Controller
{
    private function antrean()
    {
        return Barang::with('kategori', 'user', 'fotos', 'video', 'donasi.kebutuhanMendesak')
            ->where('verifikasi', 'menunggu')
            ->where('status', '!=', 'ditarik');
    }

    public function dashboard()
    {
        $periodeGrafik = PeriodeGrafik::konfigurasi(request()->query('periode'));
        $barangPerTanggal = Barang::query()
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as jumlah')
            ->whereBetween('created_at', [$periodeGrafik['mulai'], $periodeGrafik['sampai']])
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal');
        $trenBarang = $periodeGrafik['bucket']->map(function ($bucket) use ($barangPerTanggal, $periodeGrafik) {
            return [
                'label' => $bucket['label'],
                'jumlah' => PeriodeGrafik::jumlahPerBucket($barangPerTanggal, $bucket, $periodeGrafik['unit']),
            ];
        });

        return view('admin.dashboard', [
            'menunggu' => $this->antrean()->count(),
            'tersedia' => Barang::where('verifikasi', 'disetujui')->where('status', 'tersedia')
                ->whereDoesntHave('permintaan', fn ($q) => $q->where('status', 'menunggu'))->count(),
            'ditolak'  => Barang::where('verifikasi', 'ditolak')->count(),
            'donatur'  => User::where('role', 'donatur')->count(),
            'penerima' => User::where('role', 'penerima')->count(),
            'penerimaMenunggu' => User::where('role', 'penerima')
                ->where('status_penerima', 'menunggu')
                ->whereNotNull('email_verified_at')
                ->whereNotNull('foto_verifikasi')
                ->count(),
            'laporanBaru' => LaporanMasalah::where('status', 'baru')->count(),
            'laporanTerbaru' => LaporanMasalah::with(['permintaan.barang', 'pelapor'])
                ->whereIn('status', ['baru', 'ditangani'])->latest()->take(3)->get(),
            'terbaru'  => $this->antrean()->latest()->take(5)->get(),
            'trenBarang' => $trenBarang,
            'periodeGrafik' => $periodeGrafik,
            'pilihanPeriodeGrafik' => PeriodeGrafik::pilihan(),
        ]);
    }

    public function index()
    {
        return view('admin.barang', ['barang' => $this->antrean()->latest()->get()]);
    }

    public function hapusFoto(Request $request, Barang $barang, BarangMedia $foto)
    {
        $pathDihapus = null;
        $fotoTidakBisaDihapus = false;

        DB::transaction(function () use ($barang, $foto, &$pathDihapus, &$fotoTidakBisaDihapus) {
            $barangTerkunci = Barang::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($barangTerkunci->verifikasi !== 'menunggu' || $barangTerkunci->status === 'ditarik') {
                abort(404);
            }

            $fotoTerkunci = BarangMedia::query()
                ->whereKey($foto->getKey())
                ->where('barang_id', $barangTerkunci->getKey())
                ->where('jenis', 'foto')
                ->lockForUpdate()
                ->firstOrFail();

            $jumlahFoto = BarangMedia::query()
                ->where('barang_id', $barangTerkunci->getKey())
                ->where('jenis', 'foto')
                ->count();

            if ($jumlahFoto <= 1) {
                $fotoTidakBisaDihapus = true;
                return;
            }

            $pathDihapus = $fotoTerkunci->path;
            $fotoTerkunci->delete();

            $fotoTersisa = BarangMedia::query()
                ->where('barang_id', $barangTerkunci->getKey())
                ->where('jenis', 'foto')
                ->orderBy('urutan')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($fotoTersisa as $index => $media) {
                if ((int) $media->urutan !== $index + 1) {
                    $media->urutan = $index + 1;
                    $media->save();
                }
            }

            $barangTerkunci->foto = $fotoTersisa->first()->path;
            $barangTerkunci->save();
        });

        if ($fotoTidakBisaDihapus) {
            return back()->with('error', 'Setiap barang harus menyisakan minimal satu foto.');
        }

        if ($pathDihapus &&
            ! BarangMedia::query()->where('path', $pathDihapus)->exists() &&
            ! Barang::query()->where('foto', $pathDihapus)->exists()) {
            Storage::disk('public')->delete($pathDihapus);
        }

        LogAktivitas::catat(
            'barang_foto_dihapus',
            "Foto donasi '{$barang->judul}' dihapus oleh admin.",
            auth()->id()
        );

        return back()->with('status', 'Foto berhasil dihapus dari donasi.');
    }

public function setujui(Barang $barang)
{
    $barang->update(['verifikasi' => 'disetujui', 'alasan_tolak' => null, 'status' => 'menunggu_ambil']);
    $barang->loadMissing('kebutuhanMendesakItem.kebutuhanMendesak');
    $barang->kebutuhanMendesakItem?->kebutuhanMendesak?->perbaruiStatusProgres();

    // Tugas pengambilan dibuat saat barang disetujui, tanpa menunggu penerima
    $pengambilan = Pengambilan::firstOrCreate(['barang_id' => $barang->id]);
    if ($pengambilan->wasRecentlyCreated) {
        NotifikasiPetugas::kirim(
            'Pengambilan baru tersedia',
            "Barang '{$barang->judul}' siap dijemput. Buka daftar pengambilan untuk mengambil tugas.",
            '/petugas/pengambilan'
        );
    }
    $barang->user->notify(new StatusDonasiBerubah(
        'Donasi disetujui',
        "Barang '{$barang->judul}' disetujui dan menunggu dijemput petugas.",
        '/barang-saya#barang-'.$barang->id
    ));

    LogAktivitas::catat('barang_disetujui', $barang->judul);

    return back()->with('status', "Barang '{$barang->judul}' disetujui. Tugas pengambilan dibuat.");
}
    public function tolak(Request $r, Barang $barang)
    {
        $data = $r->validate(['alasan_tolak' => 'required|string|max:500']);
        $barang->update(['verifikasi' => 'ditolak', 'alasan_tolak' => $data['alasan_tolak']]);
        $barang->user->notify(new StatusDonasiBerubah(
            'Donasi perlu diperbaiki',
            "Barang '{$barang->judul}' belum disetujui. Buka Barang Saya untuk melihat alasannya.",
            '/barang-saya#barang-'.$barang->id
        ));
        return back()->with('status', "Barang '{$barang->judul}' ditolak.");
    }
}
