<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Tugas;
use App\Models\User;
use App\Notifications\StatusDonasiBerubah;
use App\Support\PenarikanBarang;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AdminPengirimanController extends Controller
{
    private function validasi(Request $r): void
    {
        $r->validate([
            'petugas' => 'nullable|integer',
            'dari'    => 'nullable|date',
            'sampai'  => 'nullable|date',
            'q'       => 'nullable|string|max:100',
        ]);
    }

    private function kueri(Request $r, string $tab)
    {
        $tgl = $tab === 'selesai' ? 'selesai_at' : 'created_at';

        return Tugas::with('permintaan.barang.kategori', 'permintaan.barang.user', 'permintaan.barang.pengambilan', 'permintaan.barang.donasi.kebutuhanMendesak', 'permintaan.penerima', 'petugas')
            ->whereHas('permintaan', fn ($q) => $q->where('status', 'disetujui'))
            ->when($tab === 'selesai', fn ($q) => $q->where('status', 'selesai'), fn ($q) => $q->where('status', '!=', 'selesai'))
            ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
            ->when($r->filled('dari'), fn ($q) => $q->whereDate($tgl, '>=', $r->dari))
            ->when($r->filled('sampai'), fn ($q) => $q->whereDate($tgl, '<=', $r->sampai))
            ->when($r->filled('q'), function ($q) use ($r) {
                $k = $r->q;
                $q->where(fn ($w) => $w
                    ->whereHas('permintaan.barang', fn ($b) => $b->where('judul', 'like', "%{$k}%"))
                    ->orWhereHas('permintaan.barang.user', fn ($u) => $u->where('name', 'like', "%{$k}%"))
                    ->orWhereHas('permintaan.penerima', fn ($u) => $u->where('name', 'like', "%{$k}%")));
            })
            ->latest($tgl);
    }

    public function index(Request $r)
    {
        $this->validasi($r);
        $tab     = in_array($r->query('tab'), ['pengambilan', 'ditinjau', 'berlangsung', 'terlambat', 'rencana-jemput', 'pengantaran-gagal'], true) ? $r->query('tab') : 'selesai';
        $selesai = fn () => Tugas::where('status', 'selesai');

        $daftar = $tab === 'rencana-jemput'
            ? Pengambilan::with('barang.kategori', 'barang.user', 'petugas')
                ->where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)->whereNotNull('petugas_id')
                ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
                ->when($r->filled('dari'), fn ($q) => $q->whereDate('rencana_ambil_at', '>=', $r->dari))
                ->when($r->filled('sampai'), fn ($q) => $q->whereDate('rencana_ambil_at', '<=', $r->sampai))
                ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('barang', fn ($b) => $b->where('judul', 'like', '%'.$r->q.'%')
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$r->q.'%')))
                    ->orWhereHas('petugas', fn ($u) => $u->where('name', 'like', '%'.$r->q.'%'))))
                ->orderByRaw('rencana_ambil_at IS NULL')
                ->orderBy('rencana_ambil_at')->oldest('ditugaskan_at')->paginate(20)->withQueryString()
            : ($tab === 'pengantaran-gagal'
            ? Tugas::with('permintaan.barang.kategori', 'permintaan.barang.user', 'permintaan.penerima', 'petugas')
                ->where('status', 'ditugaskan')->where('pengantaran_perlu_ditinjau', true)
                ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
                ->when($r->filled('q'), function ($q) use ($r) {
                    $kata = '%'.$r->q.'%';
                    $q->where(fn ($w) => $w
                        ->whereHas('permintaan.barang', fn ($b) => $b->where('judul', 'like', $kata)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $kata)))
                        ->orWhereHas('permintaan.penerima', fn ($u) => $u->where('name', 'like', $kata)));
                })
                ->latest('pengantaran_dilaporkan_at')->paginate(20)->withQueryString()
            : ($tab === 'terlambat'
            ? Pengambilan::with('barang.kategori', 'barang.user', 'petugas')
                ->where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)
                ->whereNotNull('petugas_id')
                ->whereNotNull('rencana_ambil_at')->where('rencana_ambil_at', '<=', now())
                ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
                ->when($r->filled('q'), fn ($q) => $q->whereHas('barang', fn ($b) => $b->where('judul', 'like', '%'.$r->q.'%')->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$r->q.'%'))))
                ->oldest('ditugaskan_at')->paginate(20)->withQueryString()
            : ($tab === 'pengambilan'
            ? Pengambilan::with('barang.kategori', 'barang.user', 'petugas')
                ->where('status', 'selesai')->whereNotNull('foto_ambil')
                ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
                ->when($r->filled('dari'), fn ($q) => $q->whereDate('diambil_at', '>=', $r->dari))
                ->when($r->filled('sampai'), fn ($q) => $q->whereDate('diambil_at', '<=', $r->sampai))
                ->when($r->filled('q'), function ($q) use ($r) {
                    $k = $r->q;
                    $q->where(fn ($w) => $w
                        ->whereHas('barang', fn ($b) => $b
                            ->where('judul', 'like', "%{$k}%")
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$k}%")))
                        ->orWhereHas('petugas', fn ($u) => $u->where('name', 'like', "%{$k}%")));
                })
                ->latest('diambil_at')->paginate(20)->withQueryString()
            : ($tab === 'ditinjau'
                ? Pengambilan::with('barang.kategori', 'barang.user', 'petugas')
                    ->where('perlu_pemeriksaan', true)
                    ->when($r->filled('petugas'), fn ($q) => $q->where('petugas_id', $r->petugas))
                    ->when($r->filled('dari'), fn ($q) => $q->whereDate('dilaporkan_at', '>=', $r->dari))
                    ->when($r->filled('sampai'), fn ($q) => $q->whereDate('dilaporkan_at', '<=', $r->sampai))
                    ->when($r->filled('q'), function ($q) use ($r) {
                        $k = $r->q;
                        $q->where(fn ($w) => $w
                            ->whereHas('barang', fn ($b) => $b
                                ->where('judul', 'like', "%{$k}%")
                                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$k}%")))
                            ->orWhereHas('petugas', fn ($u) => $u->where('name', 'like', "%{$k}%")));
                    })
                    ->latest('dilaporkan_at')->paginate(20)->withQueryString()
                : $this->kueri($r, $tab)->paginate(20)->withQueryString()))));

        if ($tab === 'rencana-jemput') {
            $petugasIds = $daftar->getCollection()->pluck('petugas_id')->filter()->unique();
            $aktivitas = LogAktivitas::whereIn('user_id', $petugasIds)
                ->whereIn('aksi', [
                    'pengambilan_ditugaskan', 'rencana_pengambilan_diperbarui', 'pengambilan_dilepas',
                    'barang_diambil', 'pengambilan_dihentikan_petugas', 'pengalihan_pengambilan_disetujui_petugas',
                    'pengalihan_pengambilan_ditolak_petugas',
                ])->latest('created_at')->limit(500)->get();

            $daftar->getCollection()->each(function (Pengambilan $item) use ($aktivitas) {
                $pola = '/Pengambilan #'.preg_quote((string) $item->id, '/').'(?![0-9])/';
                $item->setAttribute('aktivitas_petugas', $aktivitas->first(fn (LogAktivitas $log) =>
                    (int) $log->user_id === (int) $item->petugas_id
                    && preg_match($pola, (string) $log->keterangan)
                ));
            });
        }

        return view('admin.pengiriman', [
            'tab'         => $tab,
            'daftar'      => $daftar,
            'petugas'     => User::where('role', 'petugas')->orderBy('name')->get(['id', 'name']),
            'total'       => $selesai()->count(),
            'bulanIni'    => $selesai()->whereMonth('selesai_at', now()->month)->whereYear('selesai_at', now()->year)->count(),
            'rata'        => $selesai()->whereNotNull('ditugaskan_at')
                                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, ditugaskan_at, selesai_at)) as m')->value('m'),
            'berlangsung' => Tugas::where('status', '!=', 'selesai')->whereHas('permintaan', fn ($q) => $q->where('status', 'disetujui'))->count(),
            'jemputTerlambat' => Pengambilan::where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)
                ->whereNotNull('petugas_id')->whereNotNull('rencana_ambil_at')->where('rencana_ambil_at', '<=', now())->count(),
        ]);
    }

    public function jadwalkanUlangPengantaran(Request $request, Tugas $tugas)
    {
        $data = $request->validate([
            'jadwal_ulang_at' => 'required|date|after:now',
        ], [
            'jadwal_ulang_at.required' => 'Pilih tanggal dan waktu pengantaran baru.',
            'jadwal_ulang_at.after' => 'Jadwal baru harus setelah waktu sekarang.',
        ]);

        $tugas = DB::transaction(function () use ($tugas, $data) {
            $terkunci = Tugas::with('permintaan.barang', 'permintaan.penerima', 'petugas')
                ->lockForUpdate()->findOrFail($tugas->id);
            abort_unless($terkunci->status === 'ditugaskan' && $terkunci->pengantaran_perlu_ditinjau, 404);

            $terkunci->update([
                'pengantaran_perlu_ditinjau' => false,
                'jadwal_ulang_at' => $data['jadwal_ulang_at'],
                'perkiraan_tiba_mulai_at' => null,
                'perkiraan_tiba_sampai_at' => null,
            ]);

            return $terkunci->fresh(['permintaan.barang', 'permintaan.penerima', 'petugas']);
        });

        $judulBarang = $tugas->permintaan->barang->judul;
        $waktu = $tugas->jadwal_ulang_at->locale('id')->translatedFormat('l, d F Y H:i');
        $pesan = "Pengantaran '{$judulBarang}' dijadwalkan ulang pada {$waktu}.";
        $tugas->permintaan->penerima->notify(new StatusDonasiBerubah('Jadwal pengantaran diperbarui', $pesan, '/permintaan-saya#permintaan-'.$tugas->permintaan_id));
        $tugas->petugas?->notify(new StatusDonasiBerubah('Jadwal pengantaran diperbarui', $pesan, '/petugas/pengiriman'));
        LogAktivitas::catat('pengantaran_dijadwalkan_ulang', 'Tugas #'.$tugas->id.' | '.$waktu);

        return back()->with('status', "Pengantaran dijadwalkan ulang untuk {$waktu}. Barang tetap ditahan untuk penerima yang sama.");
    }

    public function tarikPengantaranGagal(Request $request, Tugas $tugas, PenarikanBarang $penarikan)
    {
        $data = $request->validate(['alasan_ditarik' => 'required|string|max:500']);
        abort_unless($tugas->status === 'ditugaskan' && $tugas->pengantaran_perlu_ditinjau, 404);

        if (! $penarikan->tarik($tugas->permintaan->barang, $data['alasan_ditarik'])) {
            return back()->with('error', 'Barang tidak dapat ditarik karena statusnya sudah berubah.');
        }

        return back()->with('status', 'Barang ditarik dari penyaluran dan permintaannya dibatalkan.');
    }

    public function mintaFotoSerahUlang(Request $request, Tugas $tugas)
    {
        $data = $request->validate(['alasan' => 'required|string|max:500']);
        abort_unless($tugas->status === 'selesai' && $tugas->status_bukti_serah === 'menunggu_tinjauan', 404);

        $tugas->update([
            'status_bukti_serah' => 'perlu_foto_ulang',
            'alasan_foto_serah_ulang' => trim($data['alasan']),
        ]);

        $tugas->petugas?->notify(new StatusDonasiBerubah(
            'Admin meminta foto bukti ulang',
            'Admin meminta foto bukti serah terima yang lebih jelas untuk "'.$tugas->permintaan->barang->judul.'". Alasan: '.$data['alasan'],
            '/petugas/pengiriman'
        ));
        LogAktivitas::catat('foto_bukti_serah_diminta_ulang', 'Tugas #'.$tugas->id.' | '.$data['alasan']);

        return back()->with('status', 'Permintaan foto ulang dikirim ke petugas.');
    }

    public function setujuiFotoSerah(Tugas $tugas)
    {
        abort_unless($tugas->status === 'selesai' && $tugas->status_bukti_serah === 'menunggu_tinjauan', 404);

        $tugas->update(['status_bukti_serah' => 'disetujui', 'alasan_foto_serah_ulang' => null]);
        $tugas->petugas?->notify(new StatusDonasiBerubah(
            'Bukti serah terima disetujui',
            'Admin menyetujui foto bukti pengantaran "'.$tugas->permintaan->barang->judul.'".',
            '/petugas/riwayat?tab=pengiriman'
        ));
        LogAktivitas::catat('foto_bukti_serah_disetujui', 'Tugas #'.$tugas->id);

        return back()->with('status', 'Foto bukti serah terima disetujui.');
    }

    public function hubungiPetugas(Pengambilan $pengambilan)
    {
        abort_unless($pengambilan->status === 'ditugaskan' && ! $pengambilan->perlu_pemeriksaan && $pengambilan->rencana_ambil_at?->lte(now()), 404);
        abort_unless($pengambilan->petugas_id, 404);
        abort_if($pengambilan->status_pengalihan === 'menunggu', 409);

        $pengambilan->update(['admin_dihubungi_at' => now(), 'status_pengalihan' => null, 'pengalihan_diminta_at' => null]);
        LogAktivitas::catat('admin_menghubungi_petugas_pengambilan', 'Pengambilan #'.$pengambilan->id);

        return back()->with('status', 'Waktu admin menghubungi petugas dicatat. Permintaan pengalihan tersedia setelah 30 menit.');
    }

    public function ajukanPengalihan(Pengambilan $pengambilan)
    {
        abort_unless(
            $pengambilan->status === 'ditugaskan'
                && ! $pengambilan->perlu_pemeriksaan
                && $pengambilan->rencana_ambil_at?->lte(now())
                && $pengambilan->petugas_id
                && $pengambilan->admin_dihubungi_at?->lte(now()->subMinutes(30))
                && $pengambilan->status_pengalihan !== 'menunggu',
            404
        );

        $pengambilan->update(['status_pengalihan' => 'menunggu', 'pengalihan_diminta_at' => now()]);
        $pengambilan->petugas->notify(new \App\Notifications\StatusDonasiBerubah(
            'Konfirmasi pengalihan tugas',
            'Admin meminta konfirmasi apakah tugas penjemputan barang "'.$pengambilan->barang->judul.'" boleh dialihkan. Pilih setuju atau tolak di halaman Pengambilan.',
            '/petugas/pengambilan'
        ));
        LogAktivitas::catat('admin_meminta_pengalihan_pengambilan', 'Pengambilan #'.$pengambilan->id);

        return back()->with('status', 'Permintaan pengalihan dikirim. Petugas harus menyetujuinya sebelum tugas masuk kembali ke antrean.');
    }

    public function lanjutkanPengambilan(Pengambilan $pengambilan)
    {
        abort_unless($pengambilan->perlu_pemeriksaan && $pengambilan->status === 'ditugaskan', 404);

        $pengambilan->update([
            'status' => 'baru',
            'petugas_id' => null,
            'ditugaskan_at' => null,
            'rencana_ambil_at' => null,
            'perlu_pemeriksaan' => false,
            'alasan_pemeriksaan' => null,
            'dilaporkan_at' => null,
            'jumlah_ditemukan' => null,
        ]);

        LogAktivitas::catat('pengambilan_dikembalikan_ke_antrean', 'Pengambilan #'.$pengambilan->id);

        return back()->with('status', 'Pengambilan dikembalikan ke antrean setelah ditinjau.');
    }

    public function terimaBarangDiPosko(Pengambilan $pengambilan)
    {
        if ((float) $pengambilan->jumlah_ditemukan <= 0) {
            return back()->with('error', 'Jumlah yang ditemukan nol. Tarik barang jika memang tidak ada barang yang diterima.');
        }

        $hasil = DB::transaction(function () use ($pengambilan) {
            $terkunci = Pengambilan::with('barang.user')->lockForUpdate()->findOrFail($pengambilan->id);
            abort_unless($terkunci->status === 'selesai' && $terkunci->perlu_pemeriksaan, 404);
            if ((float) $terkunci->jumlah_ditemukan <= 0) {
                return null;
            }
            $barang = $terkunci->barang()->lockForUpdate()->firstOrFail();

            $barang->update([
                'status' => 'tersedia',
                'jumlah' => $terkunci->jumlah_ditemukan,
            ]);
            $terkunci->update(['perlu_pemeriksaan' => false]);

            return [$terkunci->fresh('barang.user'), $barang->jumlah];
        });

        if ($hasil === null) {
            return back()->with('error', 'Jumlah barang berubah atau kosong. Periksa kembali sebelum menyetujui barang masuk posko.');
        }

        [$terkunci, $jumlah] = $hasil;
        $terkunci->barang->user?->notify(new StatusDonasiBerubah(
            'Pemeriksaan barang selesai',
            'Admin sudah memeriksa barang "'.$terkunci->barang->judul.'". Barang diterima di posko dengan jumlah '.$jumlah.' '.$terkunci->barang->satuan.'.',
            '/barang-saya#barang-'.$terkunci->barang_id
        ));
        LogAktivitas::catat('barang_di_posko_disetujui_admin', 'Pengambilan #'.$terkunci->id.' | '.$terkunci->barang->judul.' | '.$jumlah.' '.$terkunci->barang->satuan);

        return back()->with('status', 'Barang disetujui masuk ke posko dan jumlah katalog disesuaikan dengan hasil pemeriksaan.');
    }

    public function ekspor(Request $r)
    {
        $this->validasi($r);
        LogAktivitas::catat('riwayat_diekspor', 'Riwayat pengiriman selesai');

        // Cegah "CSV injection": sel yang diawali = + - @ diberi tanda petik
        $aman = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;
        $nama = 'riwayat-pengiriman-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($r, $aman) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // supaya Excel membaca UTF-8
            fputcsv($out, ['ID Tugas', 'Selesai', 'Barang', 'Kategori', 'Donatur', 'Penerima', 'Petugas', 'Ditugaskan', 'Diambil', 'Durasi (menit)', 'Catatan']);

            foreach ($this->kueri($r, 'selesai')->take(5000)->get() as $t) {
                $b = $t->permintaan->barang;

                fputcsv($out, array_map($aman, [
                    $t->id,
                    optional($t->selesai_at)->format('Y-m-d H:i'),
                    $b->judul,
                    $b->kategori->nama,
                    $b->user->name,
                    $t->permintaan->penerima->name,
                    $t->petugas->name ?? '-',
                    optional($t->ditugaskan_at)->format('Y-m-d H:i'),
                    optional($t->diambil_at)->format('Y-m-d H:i'),
                    ($t->ditugaskan_at && $t->selesai_at) ? $t->ditugaskan_at->diffInMinutes($t->selesai_at) : '',
                    $t->catatan,
                ]));
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
