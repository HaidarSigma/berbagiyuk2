<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KebutuhanMendesak;
use App\Models\KebutuhanMendesakItem;
use App\Models\BarangMedia;
use App\Models\Kategori;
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
use App\Support\PenarikanBarang;
use App\Support\KelayakanPemindahanBarang;

class AdminBarangController extends Controller
{
    private function antrean()
    {
        return Barang::with('kategori', 'user', 'fotos', 'video', 'donasi.kebutuhanMendesak', 'donasi.barangs:id,donasi_id')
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
                ->whereNotNull('foto_ktp_verifikasi')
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

    public function kelola(Request $request)
    {
        $tab = $request->query('tab') === 'ditarik' ? 'ditarik' : 'aktif';
        $query = Barang::with('kategori', 'user', 'donasi.kebutuhanMendesak', 'pengambilan.petugas', 'permintaan.penerima', 'permintaan.tugas.petugas', 'kebutuhanMendesakTujuan.kebutuhanMendesak', 'kebutuhanMendesakItem.kebutuhanMendesak')
            ->when($tab === 'ditarik', fn ($q) => $q->where('status', 'ditarik'), fn ($q) => $q->whereNotIn('status', ['ditarik', 'selesai']))
            ->latest();

        return view('admin.barang-kelola', [
            'barang' => $query->paginate(20)->withQueryString(),
            'tab' => $tab,
            'pengajuanPemindahan' => Barang::with(['user', 'kategori', 'kebutuhanMendesakTujuan.kebutuhanMendesak'])
                ->whereIn('kebutuhan_mendesak_status', ['menunggu_persetujuan_donatur', 'menunggu_pemeriksaan_admin'])
                ->latest('updated_at')->get(),
            'targetKebutuhan' => KebutuhanMendesakItem::with('kebutuhanMendesak')
                ->whereHas('kebutuhanMendesak', fn ($q) => $q->where('status', 'mendukung'))
                ->orderBy('nama')->get(),
        ]);
    }

    public function usulkanPemindahan(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:kebutuhan_mendesak_items,id'],
        ]);
        $target = KebutuhanMendesakItem::findOrFail($data['target_id']);
        $alasan = KelayakanPemindahanBarang::alasanTidakLayak($barang, $target);
        if ($alasan) return back()->with('error', $alasan);

        DB::transaction(function () use ($barang, $target) {
            $terkunci = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();
            $alasan = KelayakanPemindahanBarang::alasanTidakLayak($terkunci, $target);
            abort_if($alasan, 422, $alasan);
            $terkunci->update([
                'kebutuhan_mendesak_tujuan_id' => $target->id,
                'kebutuhan_mendesak_status' => 'menunggu_persetujuan_donatur',
                'kebutuhan_mendesak_diajukan_oleh' => 'admin',
                'kebutuhan_mendesak_catatan' => null,
                'kebutuhan_mendesak_dikonfirmasi_at' => null,
            ]);
        });

        $barang->user?->notify(new StatusDonasiBerubah(
            'Persetujuan pemindahan barang',
            'Admin mengusulkan barang "'.$barang->judul.'" untuk kebutuhan mendesak "'.$target->nama.'". Beri keputusan di halaman Barang Saya.',
            '/barang-saya#barang-'.$barang->id
        ));
        LogAktivitas::catat('usulan_pemindahan_kebutuhan_mendesak', $barang->judul.' menunggu persetujuan donatur untuk '.$target->nama);

        return back()->with('status', 'Usulan dikirim ke donatur. Barang belum dipindahkan.');
    }

    public function tanggapiPemindahan(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan' => ['nullable', 'string', 'max:500', 'required_if:keputusan,tolak'],
        ]);
        abort_unless($barang->kebutuhan_mendesak_status === 'menunggu_pemeriksaan_admin' && $barang->kebutuhan_mendesak_tujuan_id, 409);
        $target = KebutuhanMendesakItem::with('kebutuhanMendesak')->findOrFail($barang->kebutuhan_mendesak_tujuan_id);

        if ($data['keputusan'] === 'setujui') {
            $alasan = KelayakanPemindahanBarang::alasanTidakLayak($barang, $target, true);
            if ($alasan) return back()->with('error', 'Barang belum bisa dipindahkan: '.$alasan);
            DB::transaction(function () use ($barang, $target, $request) {
                $terkunci = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();
                $alasan = KelayakanPemindahanBarang::alasanTidakLayak($terkunci, $target, true);
                abort_if($alasan, 422, $alasan);
                $terkunci->update([
                    'kebutuhan_mendesak_item_id' => $target->id,
                    'kebutuhan_mendesak_status' => 'disetujui',
                    'kebutuhan_mendesak_catatan' => 'Diperiksa dan disetujui admin '.$request->user()->name.'.',
                ]);
            });
            $target->kebutuhanMendesak?->perbaruiStatusProgres();
            $barang->user?->notify(new StatusDonasiBerubah('Barang dialihkan ke kebutuhan mendesak', 'Barang "'.$barang->judul.'" sudah disetujui admin untuk kebutuhan "'.$target->nama.'".', '/barang-saya#barang-'.$barang->id));
            LogAktivitas::catat('barang_dipindahkan_ke_kebutuhan_mendesak', $barang->judul.' dialihkan ke '.$target->nama);

            return back()->with('status', 'Barang cocok dan sudah dipindahkan ke kebutuhan mendesak.');
        }

        $barang->update([
            'kebutuhan_mendesak_status' => 'ditolak',
            'kebutuhan_mendesak_catatan' => $data['catatan'],
        ]);
        $barang->user?->notify(new StatusDonasiBerubah('Pengajuan kebutuhan mendesak belum disetujui', 'Barang "'.$barang->judul.'" belum dipindahkan. Catatan admin: '.$data['catatan'], '/barang-saya#barang-'.$barang->id));
        LogAktivitas::catat('pemindahan_kebutuhan_mendesak_ditolak', $barang->judul.' — '.$data['catatan']);

        return back()->with('status', 'Pengajuan ditolak. Barang tetap pada penyaluran semula.');
    }

    private function filterArsip(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:menunggu_ambil,tersedia,diproses,selesai,ditarik',
            'kategori_id' => 'nullable|integer|exists:kategoris,id',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
    }

    private function kueriArsip(array $filter)
    {
        return Barang::with('kategori', 'user', 'fotos', 'video')
            ->when($filter['q'] ?? null, fn ($query, $kata) => $query->where(function ($cari) use ($kata) {
                $cari->where('judul', 'like', "%{$kata}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$kata}%")
                        ->orWhere('email', 'like', "%{$kata}%"));
            }))
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filter['kategori_id'] ?? null, fn ($query, $kategori) => $query->where('kategori_id', $kategori))
            ->when($filter['dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('created_at', '>=', $tanggal))
            ->when($filter['sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('created_at', '<=', $tanggal));
    }

    public function arsip(Request $request)
    {
        $filter = $this->filterArsip($request);
        $barang = $this->kueriArsip($filter)->latest()->paginate(15)->withQueryString();

        return view('admin.barang-arsip', [
            'barang' => $barang,
            'kategori' => Kategori::orderBy('nama')->get(),
            'filter' => $filter,
        ]);
    }

    public function eksporArsip(Request $request)
    {
        $filter = $this->filterArsip($request);
        LogAktivitas::catat('arsip_barang_diekspor', 'Arsip barang diekspor ke CSV');

        // Lindungi Excel dari CSV injection pada kolom yang berasal dari input pengguna.
        $aman = fn ($nilai) => preg_match('/^[=+\-@\t\r]/', (string) $nilai) ? "'".$nilai : $nilai;
        $nama = 'arsip-barang-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filter, $aman) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID Barang', 'Tanggal Masuk', 'Nama Barang', 'Kategori', 'Kondisi', 'Jumlah',
                'Donatur', 'Email Donatur', 'Status Barang', 'Status Verifikasi', 'Batas Konsumsi',
                'Alasan Penarikan', 'Catatan Verifikasi', 'Tautan Foto',
            ]);

            $this->kueriArsip($filter)->chunkById(500, function ($barang) use ($out, $aman) {
                foreach ($barang as $item) {
                    $tautanFoto = $item->fotos->map(fn ($foto) => \App\Support\Gambar::url($foto->path))->filter()->implode(' | ');
                    if ($tautanFoto === '' && $item->foto) {
                        $tautanFoto = \App\Support\Gambar::url($item->foto) ?: '';
                    }

                    fputcsv($out, array_map($aman, [
                        $item->id,
                        $item->created_at?->format('Y-m-d H:i'),
                        $item->judul,
                        $item->kategori?->nama,
                        $item->kondisi,
                        $item->jumlahLabel(),
                        $item->user?->name,
                        $item->user?->email,
                        $item->status,
                        $item->verifikasi,
                        $item->tanggal_kedaluwarsa?->format('Y-m-d'),
                        $item->alasan_ditarik,
                        $item->alasan_tolak,
                        $tautanFoto,
                    ]));
                }
            });

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function tarik(Request $request, Barang $barang, PenarikanBarang $penarikan)
    {
        $data = $request->validate(['alasan_ditarik' => 'required|string|max:500']);

        if (! $penarikan->tarik($barang, $data['alasan_ditarik'])) {
            return back()->with('error', 'Barang sudah ditarik, selesai disalurkan, atau tidak bisa diproses lagi.');
        }

        return back()->with('status', "Barang '{$barang->judul}' berhasil ditarik dari penyaluran.");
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
