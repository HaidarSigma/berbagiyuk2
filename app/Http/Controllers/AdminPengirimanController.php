<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Tugas;
use App\Models\User;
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
        $tab     = in_array($r->query('tab'), ['pengambilan', 'ditinjau', 'berlangsung', 'terlambat'], true) ? $r->query('tab') : 'selesai';
        $selesai = fn () => Tugas::where('status', 'selesai');

        $daftar = $tab === 'terlambat'
            ? Pengambilan::with('barang.kategori', 'barang.user', 'petugas')
                ->where('status', 'ditugaskan')->where('perlu_pemeriksaan', false)
                ->whereNotNull('petugas_id')
                ->whereNotNull('ditugaskan_at')->where('ditugaskan_at', '<=', now()->subHours(2))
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
                : $this->kueri($r, $tab)->paginate(20)->withQueryString()));

        return view('admin.pengiriman', [
            'tab'         => $tab,
            'daftar'      => $daftar,
            'petugas'     => User::where('role', 'petugas')->orderBy('name')->get(['id', 'name']),
            'total'       => $selesai()->count(),
            'bulanIni'    => $selesai()->whereMonth('selesai_at', now()->month)->whereYear('selesai_at', now()->year)->count(),
            'rata'        => $selesai()->whereNotNull('ditugaskan_at')
                                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, ditugaskan_at, selesai_at)) as m')->value('m'),
            'berlangsung' => Tugas::where('status', '!=', 'selesai')->count(),
        ]);
    }

    public function hubungiPetugas(Pengambilan $pengambilan)
    {
        abort_unless($pengambilan->status === 'ditugaskan' && ! $pengambilan->perlu_pemeriksaan && $pengambilan->ditugaskan_at?->lte(now()->subHours(2)), 404);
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
                && $pengambilan->ditugaskan_at?->lte(now()->subHours(2))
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
            'perlu_pemeriksaan' => false,
            'alasan_pemeriksaan' => null,
            'dilaporkan_at' => null,
        ]);

        LogAktivitas::catat('pengambilan_dikembalikan_ke_antrean', 'Pengambilan #'.$pengambilan->id);

        return back()->with('status', 'Pengambilan dikembalikan ke antrean setelah ditinjau.');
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
