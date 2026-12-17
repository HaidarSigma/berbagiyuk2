<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Notifications\StatusDonasiBerubah;
use App\Support\NotifikasiAdmin;
use App\Support\PeriodeGrafik;

class PetugasController extends Controller
{
    private const REL_AMBIL = ['barang.kategori', 'barang.user', 'barang.fotos', 'barang.video', 'barang.donasi.kebutuhanMendesak'];
    private const REL_KIRIM = ['permintaan.barang.kategori', 'permintaan.barang.fotos', 'permintaan.barang.video', 'permintaan.barang.donasi.kebutuhanMendesak', 'permintaan.penerima', 'permintaan.laporanMasalah'];

    // Barang dari satu donasi diambil dalam satu kunjungan
    private function kelompok($koleksi)
    {
        return $koleksi->groupBy(fn ($p) => $p->barang->donasi_id ?? 'b'.$p->barang_id);
    }

    public function dashboard()
    {
        $id    = auth()->id();
        $bulan = fn ($q, $kolom) => $q->whereMonth($kolom, now()->month)->whereYear($kolom, now()->year);
        $periodeGrafik = PeriodeGrafik::konfigurasi(request()->query('periode'));
        $pengambilanPerTanggal = Pengambilan::query()
            ->selectRaw('DATE(diambil_at) as tanggal, COUNT(*) as jumlah')
            ->where('petugas_id', $id)
            ->where('status', 'selesai')
            ->whereNotNull('diambil_at')
            ->whereBetween('diambil_at', [$periodeGrafik['mulai'], $periodeGrafik['sampai']])
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal');
        $pengirimanPerTanggal = Tugas::query()
            ->selectRaw('DATE(selesai_at) as tanggal, COUNT(*) as jumlah')
            ->where('petugas_id', $id)
            ->where('status', 'selesai')
            ->whereNotNull('selesai_at')
            ->whereBetween('selesai_at', [$periodeGrafik['mulai'], $periodeGrafik['sampai']])
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal');
        $trenTugas = $periodeGrafik['bucket']->map(function ($bucket) use ($pengambilanPerTanggal, $pengirimanPerTanggal, $periodeGrafik) {
            return [
                'label' => $bucket['label'],
                'pengambilan' => PeriodeGrafik::jumlahPerBucket($pengambilanPerTanggal, $bucket, $periodeGrafik['unit']),
                'pengiriman' => PeriodeGrafik::jumlahPerBucket($pengirimanPerTanggal, $bucket, $periodeGrafik['unit']),
            ];
        });

        return view('petugas.dashboard', [
            'ambilBaru'  => Pengambilan::where('status', 'baru')->count(),
            'ambilSaya'  => Pengambilan::where('petugas_id', $id)->where('status', 'ditugaskan')->count(),
            'kirimBaru'  => Tugas::where('status', 'baru')->count(),
            'kirimSaya'  => Tugas::where('petugas_id', $id)->where('status', 'ditugaskan')->count(),
            'ambilBulan' => $bulan(Pengambilan::where('petugas_id', $id)->where('status', 'selesai'), 'diambil_at')->count(),
            'kirimBulan' => $bulan(Tugas::where('petugas_id', $id)->where('status', 'selesai'), 'selesai_at')->count(),
            'trenTugas' => $trenTugas,
            'periodeGrafik' => $periodeGrafik,
            'pilihanPeriodeGrafik' => PeriodeGrafik::pilihan(),
        ]);
    }

    // ---------- Pengambilan: donatur ke posko ----------
    public function pengambilan()
    {
        return view('petugas.pengambilan', [
            'kelompok' => $this->kelompok(Pengambilan::with(self::REL_AMBIL)
                ->where('petugas_id', auth()->id())->where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)
                ->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->latest('ditugaskan_at')->get()),
            'tersedia' => $this->kelompok(Pengambilan::with(self::REL_AMBIL)
                ->where('status', 'baru')->where('perlu_pemeriksaan', false)
                ->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->oldest()->get()),
        ]);
    }

    public function ambilPengambilan(Request $r)
    {
        $r->validate(['id' => 'required|array|min:1', 'id.*' => 'integer']);

        $jumlah = DB::transaction(function () use ($r) {
            $n = 0;
            foreach (Pengambilan::with('barang.user')->whereIn('id', $r->id)->where('status', 'baru')
                ->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->lockForUpdate()->get() as $p) {
                $p->update([
                    'status' => 'ditugaskan', 'petugas_id' => auth()->id(), 'ditugaskan_at' => now(),
                    'terlambat_diberitahu_at' => null, 'admin_dihubungi_at' => null,
                    'status_pengalihan' => null, 'pengalihan_diminta_at' => null,
                ]);
                $p->barang->user->notify(new StatusDonasiBerubah(
                    'Petugas ditugaskan menjemput barang',
                    "Petugas mulai menangani penjemputan '{$p->barang->judul}'.",
                    '/barang-saya#barang-'.$p->barang_id
                ));
                $n++;
            }
            return $n;
        });

        if ($jumlah === 0) {
            return back()->with('status', 'Tugas ini sudah diambil petugas lain.');
        }

        LogAktivitas::catat('pengambilan_ditugaskan', $jumlah.' barang | Pengambilan #'.implode(', #', $r->id));

        return back()->with('status', "{$jumlah} barang masuk ke tugasmu. Alamat donatur sekarang terlihat.");
    }

    public function lepasPengambilan(Pengambilan $pengambilan)
    {
        abort_unless($pengambilan->petugas_id === auth()->id() && $pengambilan->status === 'ditugaskan' && ! $pengambilan->perlu_pemeriksaan, 403);

        $pengambilan->update(['status' => 'baru', 'petugas_id' => null, 'ditugaskan_at' => null]);
        LogAktivitas::catat('pengambilan_dilepas', 'Pengambilan #'.$pengambilan->id);

        return back()->with('status', 'Tugas dilepas dan kembali ke daftar tersedia.');
    }

    public function tanggapiPengalihan(Request $request, Pengambilan $pengambilan)
    {
        $data = $request->validate(['keputusan' => 'required|in:setuju,tolak']);

        return DB::transaction(function () use ($pengambilan, $data) {
            $p = Pengambilan::with('barang.user')->lockForUpdate()->findOrFail($pengambilan->id);
            abort_unless(
                $p->petugas_id === auth()->id()
                    && $p->status === 'ditugaskan'
                    && $p->status_pengalihan === 'menunggu',
                404
            );

            if ($data['keputusan'] === 'setuju') {
                $p->update([
                    'status' => 'baru', 'petugas_id' => null, 'ditugaskan_at' => null,
                    'status_pengalihan' => 'disetujui', 'pengalihan_diminta_at' => null,
                    'admin_dihubungi_at' => null, 'terlambat_diberitahu_at' => null,
                ]);
                $pesan = 'Kamu menyetujui pengalihan tugas. Tugas sekarang tersedia di antrean dan petugas lain dapat mengambilnya.';
                NotifikasiAdmin::kirim('Petugas menyetujui pengalihan', auth()->user()->name.' melepas tugas pengambilan #'.$p->id.' setelah menyetujui pengalihan.', '/admin/pengiriman?tab=terlambat');
                LogAktivitas::catat('pengalihan_pengambilan_disetujui_petugas', 'Pengambilan #'.$p->id);
            } else {
                $p->update(['status_pengalihan' => 'ditolak', 'pengalihan_diminta_at' => null, 'admin_dihubungi_at' => null]);
                $pesan = 'Kamu menolak pengalihan. Tugas pengambilan tetap menjadi tanggung jawabmu.';
                NotifikasiAdmin::kirim('Petugas menolak pengalihan', auth()->user()->name.' menolak pengalihan tugas pengambilan #'.$p->id.'.', '/admin/pengiriman?tab=terlambat');
                LogAktivitas::catat('pengalihan_pengambilan_ditolak_petugas', 'Pengambilan #'.$p->id);
            }

            return back()->with('status', $pesan);
        });
    }

    public function laporkanPengambilan(Request $request, Pengambilan $pengambilan)
    {
        abort_unless(
            $pengambilan->petugas_id === auth()->id()
                && $pengambilan->status === 'ditugaskan'
                && ! $pengambilan->perlu_pemeriksaan,
            404
        );

        $data = $request->validate([
            'alasan_pemeriksaan' => 'required|string|max:500',
        ], [
            'alasan_pemeriksaan.required' => 'Jelaskan alasan pengambilan dihentikan.',
            'alasan_pemeriksaan.max' => 'Alasan maksimal 500 karakter.',
        ]);

        $pengambilan->update([
            'perlu_pemeriksaan' => true,
            'alasan_pemeriksaan' => $data['alasan_pemeriksaan'],
            'dilaporkan_at' => now(),
        ]);

        LogAktivitas::catat('pengambilan_dihentikan_petugas', 'Pengambilan #'.$pengambilan->id.' | '.$data['alasan_pemeriksaan']);
        NotifikasiAdmin::kirim(
            'Pengambilan donasi perlu ditinjau',
            auth()->user()->name.' menghentikan pengambilan #'.$pengambilan->id.' dan meminta pemeriksaan: '.$data['alasan_pemeriksaan'],
            '/admin/pengiriman?tab=ditinjau'
        );

        return back()->with('status', 'Pengambilan dihentikan dan dilaporkan ke admin. Barang tidak akan muncul di antrean petugas sampai ditinjau.');
    }

    // Satu kunjungan: beberapa barang diambil sekaligus, tiap barang dikonfirmasi lewat label QR
    public function selesaiPengambilan(Request $r)
    {
        $r->validate([
            'pengambilan_id'   => 'required|array|min:1',
            'pengambilan_id.*' => 'integer',
            'token_barang'     => 'nullable|array',
            'token_barang.*'   => 'string|max:60',
            'token_manual'     => 'nullable|string|max:60',
        ], [
            'pengambilan_id.required' => 'Centang minimal satu barang yang diambil.',
        ]);

        $tokenBarang = array_values(array_filter(array_merge(
            $r->input('token_barang', []),
            [$r->input('token_manual')]
        ), fn ($token) => is_string($token) && trim($token) !== ''));

        if ($tokenBarang === []) {
            return back()->withErrors(['token_barang' => 'Pindai label QR atau masukkan ID label, lalu tekan Tambah sebelum menyelesaikan pengambilan.']);
        }

        $ids    = array_unique($r->pengambilan_id);
        $daftar = Pengambilan::with('barang.user')->whereIn('id', $ids)
            ->where('petugas_id', auth()->id())->where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)
            ->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->get();

        abort_if($daftar->count() !== count($ids), 403);

        $aturanFoto = [];
        $pesanFoto = [];
        foreach ($daftar as $pengambilan) {
            $kunciFoto = 'foto_pengambilan.'.$pengambilan->id;
            $aturanFoto[$kunciFoto] = 'required|image|mimes:jpg,jpeg,png,webp|max:4096';
            $pesanFoto[$kunciFoto.'.required'] = 'Unggah foto bukti untuk barang '.$pengambilan->barang->judul.'.';
            $pesanFoto[$kunciFoto.'.image'] = 'Foto bukti untuk barang '.$pengambilan->barang->judul.' harus berupa gambar.';
            $pesanFoto[$kunciFoto.'.mimes'] = 'Foto bukti untuk barang '.$pengambilan->barang->judul.' harus JPG, PNG, atau WEBP.';
            $pesanFoto[$kunciFoto.'.max'] = 'Ukuran foto bukti setiap barang maksimal 4 MB.';
        }
        $r->validate($aturanFoto, $pesanFoto);

        $dipindai = array_map(fn ($t) => Str::upper(trim($t)), $tokenBarang);

        $belum = $daftar->filter(function ($p) use ($dipindai) {
            foreach ($dipindai as $x) {
                if (hash_equals((string) $p->barang->token, $x)) {
                    return false;
                }
            }
            return true;
        });

        if ($belum->isNotEmpty()) {
            LogAktivitas::catat('token_barang_salah', 'Pengambilan #'.$belum->pluck('id')->implode(', #'));

            return back()->withErrors([
                'token_barang' => 'Label belum dipindai atau tidak cocok untuk: '.$belum->map(fn ($p) => $p->barang->judul)->implode(', ').'.',
            ]);
        }

        $fotoPaths = [];
        try {
            foreach ($daftar as $p) {
                $path = $r->file('foto_pengambilan.'.$p->id)->store('bukti', 'local');
                if (! $path) {
                    throw new \RuntimeException('Foto bukti pengambilan gagal disimpan.');
                }
                $fotoPaths[$p->id] = $path;
            }

            DB::transaction(function () use ($daftar, $fotoPaths) {
                foreach ($daftar as $p) {
                    $p->update(['status' => 'selesai', 'foto_ambil' => $fotoPaths[$p->id], 'diambil_at' => now()]);
                    $p->barang->update(['status' => 'tersedia']);   // sekarang tersimpan di posko dan tampil untuk penerima
                    $p->barang->user->notify(new StatusDonasiBerubah(
                        'Barang sudah dijemput',
                        "'{$p->barang->judul}' sudah dijemput petugas dan disimpan di posko.",
                        '/barang-saya#barang-'.$p->barang_id
                    ));
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_values($fotoPaths));
            throw $e;
        }

        LogAktivitas::catat('barang_diambil', $daftar->count().' barang | Pengambilan #'.$daftar->pluck('id')->implode(', #'));
        NotifikasiAdmin::kirim(
            'Pengambilan barang selesai',
            auth()->user()->name.' mencatat pengambilan '.$daftar->count().' barang ke posko.',
            '/admin/log'
        );

        return redirect('/petugas/riwayat')->with('sukses', [
            'judul' => 'Pengambilan tercatat!',
            'pesan' => "{$daftar->count()} barang kini tersimpan di posko.",
        ]);
    }

    // ---------- Pengiriman: posko ke penerima ----------
    public function pengiriman()
    {
        return view('petugas.pengiriman', [
            'saya'     => Tugas::with(self::REL_KIRIM)->where('petugas_id', auth()->id())->where('status', 'ditugaskan')
                ->whereHas('permintaan.barang', fn ($q) => $q->belumKedaluwarsaMakanan())->oldest('ditugaskan_at')->get(),
            'tersedia' => Tugas::with(self::REL_KIRIM)->where('status', 'baru')
                ->whereHas('permintaan.barang', fn ($q) => $q->belumKedaluwarsaMakanan())->oldest()->get(),
        ]);
    }

    public function ambilPengiriman(Tugas $tugas)
    {
        $ok = DB::transaction(function () use ($tugas) {
            $t = Tugas::lockForUpdate()->find($tugas->id);
            if (! $t || $t->status !== 'baru'
                || ! $t->permintaan()->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->exists()) {
                return false;
            }
            $t->update(['status' => 'ditugaskan', 'petugas_id' => auth()->id(), 'ditugaskan_at' => now()]);
            return true;
        });

        if (! $ok) {
            return back()->with('status', 'Tugas ini sudah diambil petugas lain.');
        }

        $tugas->loadMissing('permintaan.penerima', 'permintaan.barang');
        $tugas->permintaan->penerima->notify(new StatusDonasiBerubah(
            'Petugas mengantar barang',
            "Petugas mulai menangani pengantaran '{$tugas->permintaan->barang->judul}'.",
            '/permintaan-saya#permintaan-'.$tugas->permintaan_id
        ));

        LogAktivitas::catat('pengiriman_ditugaskan', 'Tugas #'.$tugas->id);

        return back()->with('status', 'Tugas pengiriman diambil. Alamat penerima sekarang terlihat.');
    }

    public function lepasPengiriman(Tugas $tugas)
    {
        abort_unless($tugas->petugas_id === auth()->id() && $tugas->status === 'ditugaskan', 403);

        $tugas->update(['status' => 'baru', 'petugas_id' => null, 'ditugaskan_at' => null]);
        LogAktivitas::catat('pengiriman_dilepas', 'Tugas #'.$tugas->id);

        return back()->with('status', 'Tugas dilepas dan kembali ke daftar tersedia.');
    }

    public function selesaiPengiriman(Request $r, Tugas $tugas)
    {
        abort_unless($tugas->petugas_id === auth()->id() && $tugas->status === 'ditugaskan', 403);
        abort_unless($tugas->permintaan()->whereHas('barang', fn ($q) => $q->belumKedaluwarsaMakanan())->exists(), 404);

        $r->validate([
            'kode'    => 'required|digits:6',
            'foto'    => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'catatan' => 'nullable|string|max:300',
        ], [
            'kode.digits' => 'Kode serah terima terdiri dari 6 angka.',
        ]);

        if (! hash_equals((string) $tugas->kode_serah, (string) $r->kode)) {
            $tugas->increment('kode_salah');
            LogAktivitas::catat('kode_serah_salah', 'Tugas #'.$tugas->id);
            return back()->withErrors(['kode' => 'Kode serah terima salah. Minta penerima memeriksa kodenya di halaman Permintaan Saya.']);
        }

        $path = $r->file('foto')->store('bukti');
        $tugas->loadMissing('permintaan.penerima');

        DB::transaction(function () use ($tugas, $path, $r) {
            $tugas->update(['status' => 'selesai', 'foto_serah' => $path, 'catatan' => $r->catatan, 'selesai_at' => now()]);
            $tugas->permintaan->barang->update(['status' => 'selesai']);
            $tugas->permintaan->penerima->notify(new StatusDonasiBerubah(
                'Barang sudah diterima',
                "Pengantaran '{$tugas->permintaan->barang->judul}' selesai. Terima kasih sudah mengonfirmasi penerimaan.",
                '/permintaan-saya#permintaan-'.$tugas->permintaan_id
            ));
        });
        LogAktivitas::catat('tugas_selesai', 'Tugas #'.$tugas->id);
        NotifikasiAdmin::kirim(
            'Pengiriman barang selesai',
            auth()->user()->name.' menyelesaikan pengiriman barang "'.$tugas->permintaan->barang->judul.'".',
            '/admin/pengiriman?tab=selesai'
        );

        return redirect('/petugas/riwayat?tab=pengiriman')->with('sukses', [
            'judul' => 'Pengantaran selesai!',
            'pesan' => 'Terima kasih, barang sudah sampai ke penerima.',
        ]);
    }

    // ---------- Riwayat ----------
    public function riwayat(Request $r)
    {
        $tab = $r->query('tab') === 'pengiriman' ? 'pengiriman' : 'pengambilan';

        if ($tab === 'pengambilan') {
            $data = Pengambilan::with(self::REL_AMBIL)->where('petugas_id', auth()->id())->where('status', 'selesai')
                ->latest('diambil_at')->take(300)->get()
                ->groupBy(fn ($p) => $p->diambil_at->toDateString());
        } else {
            $data = Tugas::with(self::REL_KIRIM)->where('petugas_id', auth()->id())->where('status', 'selesai')
                ->latest('selesai_at')->paginate(15)->withQueryString();
        }

        return view('petugas.riwayat', ['tab' => $tab, 'data' => $data]);
    }

    // Bukti serah dapat dilihat admin, petugas penanggung jawab, dan pemilik donasi setelah pengiriman selesai.
    public function bukti(Tugas $tugas, string $jenis)
    {
        abort_unless(in_array($jenis, ['ambil', 'serah']), 404);

        $u = auth()->user();
        $pemilikDonasi = $u->role === 'donatur'
            && $jenis === 'serah'
            && $tugas->status === 'selesai'
            && $tugas->permintaan()->whereHas('barang', fn ($q) => $q->where('user_id', $u->id))->exists();
        abort_unless($u->role === 'admin' || $tugas->petugas_id === $u->id || $pemilikDonasi, 403);

        $path = $jenis === 'ambil' ? $tugas->foto_ambil : $tugas->foto_serah;
        abort_unless($path, 404);

        if ($u->role === 'admin') {
            LogAktivitas::catat('bukti_dibuka', 'Tugas #'.$tugas->id.' | '.$jenis);
        }

        return Storage::disk('local')->response($path);
    }

    // Foto bukti pengambilan dari donatur
    public function buktiPengambilan(Pengambilan $pengambilan)
    {
        $u = auth()->user();
        $pemilikBarang = $u->role === 'donatur'
            && $pengambilan->barang()->where('user_id', $u->id)->exists();
        abort_unless($u->role === 'admin' || $pengambilan->petugas_id === $u->id || $pemilikBarang, 403);
        abort_unless($pengambilan->foto_ambil, 404);

        if ($u->role === 'admin') {
            LogAktivitas::catat('bukti_dibuka', 'Pengambilan #'.$pengambilan->id);
        }

        return Storage::disk('local')->response($pengambilan->foto_ambil);
    }
}
