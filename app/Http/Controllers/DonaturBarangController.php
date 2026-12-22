<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMedia;
use App\Models\Kategori;
use App\Models\KebutuhanMendesak;
use App\Models\KebutuhanMendesakItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Donasi;
use Illuminate\Support\Facades\DB;
use App\Support\Wilayah;
use App\Support\NotifikasiAdmin;
use App\Support\KelayakanPemindahanBarang;
use App\Models\Pengambilan;
use App\Models\LogAktivitas;
use App\Notifications\StatusDonasiBerubah;
use App\Support\Gambar;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DonaturBarangController extends Controller
{
    private function izin(): void
    {
        abort_unless(auth()->user()->role === 'donatur', 403);
    }

    private function bolehUbah(Barang $barang): void
    {
        abort_unless($barang->user_id === auth()->id(), 403);
        abort_unless($barang->status !== 'ditarik' && in_array($barang->verifikasi, ['menunggu', 'ditolak']), 403);
    }

    private function kategoriMakananId(): ?int
    {
        $id = Kategori::where('nama', 'Makanan & Minuman')->value('id');

        return $id === null ? null : (int) $id;
    }

    private function aturan(): array
    {
        return [
            'judul'             => 'required|string|max:150',
            'kategori_id'       => 'required|exists:kategoris,id',
            'kondisi'           => 'required|in:Baru,Layak Pakai,Perlu Perbaikan',
            'jumlah'            => 'required|numeric|gt:0|decimal:0,2|max:99999999.99',
            'satuan'            => 'required|string|max:30',
            'tanggal_kedaluwarsa' => 'nullable|date|after_or_equal:today',
            'cara_penyimpanan'  => 'nullable|string|max:200',
            'syarat_penerima'   => 'required|array|min:1',
            'syarat_penerima.*' => 'in:'.implode(',', array_keys(Barang::JENIS)),
            'deskripsi'         => 'required|string',
            'lokasi'            => 'required|string|max:100',
            ...Wilayah::aturan(),
            'foto'              => 'nullable|array|size:3',
            'foto.*'            => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'video'             => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:20480',
        ];
    }

    private function pesanMedia(): array
    {
        return [
            'foto.size'        => 'Untuk mengganti foto, pilih ketiga foto baru (wajib 3) atau kosongkan semuanya.',
            'foto.*.image'     => 'Berkas foto harus berupa gambar.',
            'foto.*.mimes'     => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.*.max'       => 'Ukuran tiap foto maksimal 2 MB.',
            'video.mimetypes'  => 'Video harus berformat MP4, WEBM, atau MOV.',
            'video.max'        => 'Ukuran video maksimal 20 MB.',
        ];
    }

    public function create()
    {
        $this->izin();
        $kebutuhanAktif = KebutuhanMendesak::with('items.barangMasuk')
            ->where('status', 'mendukung')
            ->whereHas('items')
            ->latest()
            ->get()
            ->filter(fn ($kampanye) => $kampanye->items->contains(
                fn ($item) => $item->jumlahMasuk() < (float) $item->jumlah_target
            ))
            ->values();
        $kebutuhanTerpilih = $kebutuhanAktif->firstWhere('id', (int) request('kebutuhan'))?->id;

        return view('donatur.berbagi', [
            'kategori' => Kategori::all(),
            'kebutuhanAktif' => $kebutuhanAktif,
            'kebutuhanTerpilih' => $kebutuhanTerpilih,
        ]);
    }

   public function store(Request $r)
{
    $this->izin();

   if ($r->filled('kebutuhan_mendesak_id')) {
       $r->merge(['syarat_penerima' => ['korban_bencana']]);
   }

   $campaignId = $r->input('kebutuhan_mendesak_id');
   $aturan = [
        'pernyataan_kepemilikan' => 'accepted',
        'lokasi'            => 'required|string|max:100',
        ...Wilayah::aturan(),
        'kebutuhan_mendesak_id' => [
            'nullable',
            'integer',
            Rule::exists('kebutuhan_mendesaks', 'id')->where('status', 'mendukung'),
        ],
        'syarat_penerima'   => 'required|array|min:1',
        'syarat_penerima.*' => 'in:'.implode(',', array_keys(Barang::JENIS)),
        'barang'               => 'required|array|min:1|max:5',
        'barang.*.judul'       => 'required|string|max:150',
        'barang.*.kategori_id' => 'required|exists:kategoris,id',
        'barang.*.kebutuhan_mendesak_item_id' => $r->filled('kebutuhan_mendesak_id')
            ? [
                'required',
                'integer',
                Rule::exists('kebutuhan_mendesak_items', 'id')->where('kebutuhan_mendesak_id', $campaignId),
            ]
            : 'nullable',
        'barang.*.jumlah'      => 'required|numeric|gt:0|decimal:0,2|max:99999999.99',
        'barang.*.satuan'      => 'required|string|max:30',
        'barang.*.deskripsi'   => 'required|string',
        'barang.*.foto'        => 'required|array|size:3',
        'barang.*.foto.*'      => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        'barang.*.video'       => 'required|file|mimetypes:video/mp4,video/webm,video/quicktime|max:20480',
   ];

   $kategoriMakananId = $this->kategoriMakananId();
   $barangInput = $r->input('barang', []);
   if (is_array($barangInput)) {
       foreach ($barangInput as $i => $item) {
           $makanan = is_array($item)
               && $kategoriMakananId !== null
               && (int) ($item['kategori_id'] ?? 0) === $kategoriMakananId;

           $aturan["barang.$i.kondisi"] = $makanan
               ? 'required|in:Baru,Layak Pakai'
               : 'required|in:Baru,Layak Pakai,Perlu Perbaikan';
           $aturan["barang.$i.tanggal_kedaluwarsa"] = $makanan
               ? 'required|date|after_or_equal:today'
               : 'nullable|date|after_or_equal:today';
           $aturan["barang.$i.cara_penyimpanan"] = $makanan
               ? 'required|string|max:200'
               : 'nullable|string|max:200';
       }
   }

   $data = $r->validate($aturan, [
        'pernyataan_kepemilikan.accepted' => 'Centang pernyataan bahwa kamu pemilik barang atau berhak menyumbangkannya.',
        'latitude.required'             => 'Tandai titik pengambilan di peta.',
        'kebutuhan_mendesak_id.exists' => 'Kampanye bantuan ini sudah tidak aktif. Pilih kampanye lain atau kirim sebagai donasi umum.',
        'barang.required'               => 'Tambahkan minimal satu barang.',
        'barang.max'                    => 'Maksimal 5 barang dalam satu donasi.',
        'barang.*.judul.required'       => 'Nama setiap barang wajib diisi.',
        'barang.*.kategori_id.required' => 'Pilih kategori untuk setiap barang.',
       'barang.*.kondisi.in'           => 'Makanan hanya boleh berstatus kemasan utuh atau layak konsumsi.',
       'barang.*.tanggal_kedaluwarsa.required' => 'Isi tanggal kedaluwarsa atau batas konsumsi makanan.',
       'barang.*.tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa atau batas konsumsi tidak boleh lampau.',
       'barang.*.cara_penyimpanan.required' => 'Isi cara penyimpanan makanan.',
       'barang.*.cara_penyimpanan.max' => 'Cara penyimpanan maksimal 200 karakter.',
        'barang.*.deskripsi.required'   => 'Deskripsi setiap barang wajib diisi.',
        'barang.*.foto.required'        => 'Setiap barang wajib punya 3 foto.',
        'barang.*.foto.size'            => 'Setiap barang wajib punya tepat 3 foto.',
        'barang.*.foto.*.required'      => 'Ketiga foto setiap barang wajib diisi.',
        'barang.*.foto.*.image'         => 'Berkas foto harus berupa gambar.',
        'barang.*.foto.*.mimes'         => 'Format foto harus JPG, PNG, atau WEBP.',
        'barang.*.foto.*.max'           => 'Ukuran tiap foto maksimal 2 MB.',
        'barang.*.video.required'       => 'Setiap barang wajib punya 1 video.',
        'barang.*.video.mimetypes'      => 'Video harus berformat MP4, WEBM, atau MOV.',
        'barang.*.video.max'            => 'Ukuran tiap video maksimal 20 MB.',
    ]);

    if (! $r->filled('kebutuhan_mendesak_id')) {
        foreach ($data['barang'] as $item) {
            if (! empty($item['kebutuhan_mendesak_item_id'])) {
                throw ValidationException::withMessages([
                    'kebutuhan_mendesak_id' => 'Pilih kampanye bantuan untuk barang kebutuhan tersebut.',
                ]);
            }
        }
    } else {
        $itemKebutuhan = KebutuhanMendesakItem::whereIn(
            'id',
            collect($data['barang'])->pluck('kebutuhan_mendesak_item_id')
        )->withSum('barangMasuk as jumlah_masuk', 'jumlah')->get()->keyBy('id');

        foreach ($data['barang'] as $item) {
            $target = $itemKebutuhan->get((int) $item['kebutuhan_mendesak_item_id']);
            if ($target && strtolower(trim($item['satuan'])) !== strtolower(trim($target->satuan))) {
                throw ValidationException::withMessages([
                    'barang' => "Satuan barang '{$target->nama}' harus menggunakan {$target->satuan}.",
                ]);
            }
            if ($target && (float) $target->jumlah_masuk >= (float) $target->jumlah_target) {
                throw ValidationException::withMessages([
                    'barang' => "Target '{$target->nama}' sudah terpenuhi. Pilih kebutuhan lain.",
                ]);
            }
        }
    }

    $publik = [];
    $privat = [];

    try {
        $jumlah = DB::transaction(function () use ($r, $data, &$publik, &$privat) {
            $donasi = Donasi::create([
                'user_id'   => $r->user()->id,
                'kebutuhan_mendesak_id' => $data['kebutuhan_mendesak_id'] ?? null,
                'lokasi'    => $data['lokasi'],
                'latitude'  => $data['latitude'],
                'longitude' => $data['longitude'],
                'pernyataan_kepemilikan_at' => now(),
            ]);

            foreach ($data['barang'] as $b) {
                $paths = [];
                foreach ($b['foto'] as $f) {
                    $paths[] = $publik[] = Gambar::simpan($f, 'barang');
                }
                $video = $privat[] = $b['video']->store('video-barang');

                $barang = Barang::create([
                    'user_id'         => $r->user()->id,
                    'donasi_id'       => $donasi->id,
                    'kebutuhan_mendesak_item_id' => $b['kebutuhan_mendesak_item_id'] ?? null,
                    'kategori_id'     => $b['kategori_id'],
                    'judul'           => $b['judul'],
                    'deskripsi'       => $b['deskripsi'],
                    'kondisi'         => $b['kondisi'],
                    'jumlah'          => $b['jumlah'],
                    'satuan'          => $b['satuan'],
                    'tanggal_kedaluwarsa' => $b['tanggal_kedaluwarsa'] ?? null,
                    'cara_penyimpanan' => $b['cara_penyimpanan'] ?? null,
                    'syarat_penerima' => $data['syarat_penerima'],
                    'lokasi'          => $data['lokasi'],
                    'latitude'        => $data['latitude'],
                    'longitude'       => $data['longitude'],
                    'foto'            => $paths[0],
                ]);

                foreach ($paths as $i => $p) {
                    BarangMedia::create(['barang_id' => $barang->id, 'jenis' => 'foto', 'path' => $p, 'urutan' => $i]);
                }
                BarangMedia::create(['barang_id' => $barang->id, 'jenis' => 'video', 'path' => $video, 'urutan' => 0]);
            }

            \App\Models\LogAktivitas::catat('donasi_dikirim', 'Donasi #'.$donasi->id.' | '.count($data['barang']).' barang');

            return count($data['barang']);
        });
    } catch (\Throwable $e) {
        Storage::disk('public')->delete($publik);
        Storage::disk('local')->delete($privat);
        throw $e;
    }

    NotifikasiAdmin::kirim(
        'Donasi baru menunggu verifikasi',
        $r->user()->name.' mengirim '.$jumlah.' barang untuk diverifikasi.',
        '/admin/barang'
    );

    return redirect('/barang-saya')->with('sukses', [
        'judul' => 'Terima kasih sudah berbagi!',
        'pesan' => "{$jumlah} barang terkirim dan menunggu verifikasi admin.",
    ])->with('bersihkan_draf_donasi', true);
}

public function update(Request $r, Barang $barang)
{
    $this->izin();
    $this->bolehUbah($barang);

    $aturan = $this->aturan();
    $kategoriMakananId = $this->kategoriMakananId();
    $makanan = $kategoriMakananId !== null && (int) $r->input('kategori_id', 0) === $kategoriMakananId;
    $barang->loadMissing('kebutuhanMendesakItem');
    if ($barang->kebutuhanMendesakItem) {
        $aturan['satuan'] = [
            'required',
            'string',
            'max:30',
            Rule::in([$barang->kebutuhanMendesakItem->satuan]),
        ];
    }
    if ($makanan) {
        $aturan['kondisi'] = 'required|in:Baru,Layak Pakai';
        $aturan['tanggal_kedaluwarsa'] = 'required|date|after_or_equal:today';
        $aturan['cara_penyimpanan'] = 'required|string|max:200';
    }

    $data = $r->validate($aturan, [
        ...$this->pesanMedia(),
        'satuan.in' => 'Satuan untuk barang kampanye harus sesuai dengan target kebutuhan.',
        'kondisi.in' => 'Makanan hanya boleh berstatus kemasan utuh atau layak konsumsi.',
        'tanggal_kedaluwarsa.required' => 'Isi tanggal kedaluwarsa atau batas konsumsi makanan.',
        'tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa atau batas konsumsi tidak boleh lampau.',
        'cara_penyimpanan.required' => 'Isi cara penyimpanan makanan.',
        'cara_penyimpanan.max' => 'Cara penyimpanan maksimal 200 karakter.',
    ]);

    if (! $makanan) {
        $data['tanggal_kedaluwarsa'] = null;
        $data['cara_penyimpanan'] = null;
    }

    if ($r->hasFile('foto')) {
        $lama = $barang->fotos->pluck('path')->push($barang->foto)->filter()->unique()->all();
        Storage::disk('public')->delete($lama);
        $barang->fotos()->delete();

        $paths = [];
        foreach ($data['foto'] as $i => $f) {
            $paths[] = $p = Gambar::simpan($f, 'barang');
            BarangMedia::create(['barang_id' => $barang->id, 'jenis' => 'foto', 'path' => $p, 'urutan' => $i]);
        }
        $data['foto'] = $paths[0];
    } else {
        unset($data['foto']);
    }

    if ($r->hasFile('video')) {
        if ($barang->video) {
            Storage::disk('local')->delete($barang->video->path);
            $barang->video->delete();
        }
        BarangMedia::create(['barang_id' => $barang->id, 'jenis' => 'video', 'path' => $r->file('video')->store('video-barang'), 'urutan' => 0]);
    }
    unset($data['video']);

    $data['verifikasi']   = 'menunggu';
    $data['alasan_tolak'] = null;
    $barang->update($data);

    NotifikasiAdmin::kirim(
        'Barang diajukan ulang',
        $r->user()->name.' mengajukan ulang barang "'.$barang->judul.'" untuk diverifikasi.',
        '/admin/barang'
    );

    return redirect('/barang-saya')->with('sukses', [
        'judul' => 'Barang berhasil diperbarui!',
        'pesan' => 'Barang diajukan ulang dan menunggu verifikasi admin.',
    ])->with('bersihkan_draf_ubah', $barang->id);
}

    public function saya(Request $r)
{
    $this->izin();

    $tanggal = $r->validate(['tanggal' => 'nullable|date_format:Y-m-d'])['tanggal'] ?? null;
    $query = Barang::with('kategori', 'fotos', 'video', 'pengambilan.petugas', 'pengambilan.laporanMasalah', 'permintaan.tugas.petugas', 'permintaan.laporanMasalah', 'donasi.kebutuhanMendesak', 'donasi.barangs:id,donasi_id', 'kebutuhanMendesakItem.kebutuhanMendesak', 'kebutuhanMendesakTujuan.kebutuhanMendesak')
        ->where('user_id', auth()->id());
    if ($tanggal) $query->whereDate('created_at', $tanggal);

    return view('donatur.saya', [
        'barang' => $query->latest()->get(),
        'tanggalFilter' => $tanggal,
        'targetKebutuhan' => KebutuhanMendesakItem::with('kebutuhanMendesak')
            ->whereHas('kebutuhanMendesak', fn ($q) => $q->where('status', 'mendukung'))
            ->orderBy('nama')->get(),
    ]);
}

    public function edit(Barang $barang)
    {
        $this->izin();
        $this->bolehUbah($barang);
        return view('donatur.ubah', ['barang' => $barang, 'kategori' => Kategori::all()]);
    }

    public function tarik(Barang $barang)
{
    $this->izin();
    abort_unless($barang->user_id === auth()->id(), 403);
    abort_unless($barang->status === 'menunggu_ambil', 403);   // setelah diambil petugas tidak bisa ditarik

    Pengambilan::where('barang_id', $barang->id)->whereIn('status', ['baru', 'ditugaskan'])->delete();
    $barang->update(['status' => 'ditarik', 'alasan_ditarik' => 'Ditarik oleh donatur.']);
    $barang->loadMissing('kebutuhanMendesakItem.kebutuhanMendesak');
    $barang->kebutuhanMendesakItem?->kebutuhanMendesak?->perbaruiStatusProgres();
    \App\Models\LogAktivitas::catat('barang_ditarik', $barang->judul);

    return back()->with('status', 'Barang ditarik.');
}

public function ajukanKeKebutuhanMendesak(Request $request, Barang $barang, KebutuhanMendesakItem $target)
{
    $this->izin();
    abort_unless((int) $barang->user_id === (int) $request->user()->id, 403);
    $catatanTidakLayak = KelayakanPemindahanBarang::alasanTidakLayak($barang, $target);
    if ($catatanTidakLayak) {
        return back()->with('error', $catatanTidakLayak);
    }

    DB::transaction(function () use ($barang, $target) {
        $terkunci = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();
        $alasan = KelayakanPemindahanBarang::alasanTidakLayak($terkunci, $target);
        abort_if($alasan, 422, $alasan);
        $terkunci->update([
            'kebutuhan_mendesak_tujuan_id' => $target->id,
            'kebutuhan_mendesak_status' => 'menunggu_pemeriksaan_admin',
            'kebutuhan_mendesak_diajukan_oleh' => 'donatur',
            'kebutuhan_mendesak_catatan' => null,
            'kebutuhan_mendesak_dikonfirmasi_at' => now(),
        ]);
    });

    NotifikasiAdmin::kirim('Permintaan pemindahan barang ke kebutuhan mendesak', $request->user()->name.' mengajukan barang "'.$barang->judul.'" untuk kebutuhan "'.$target->nama.'". Periksa kecocokan barang di Kelola Barang.', '/admin/barang/kelola');
    LogAktivitas::catat('barang_diajukan_ke_kebutuhan_mendesak', $barang->judul.' diajukan donatur ke '.$target->nama);

    return back()->with('status', 'Pengajuan dikirim ke admin. Barang akan dipindahkan setelah kecocokannya diperiksa.');
}

public function tanggapiUsulanKebutuhanMendesak(Request $request, Barang $barang)
{
    $this->izin();
    abort_unless((int) $barang->user_id === (int) $request->user()->id, 403);
    $data = $request->validate(['keputusan' => ['required', 'in:setuju,tidak_setuju']]);
    abort_unless($barang->kebutuhan_mendesak_status === 'menunggu_persetujuan_donatur'
        && $barang->kebutuhan_mendesak_diajukan_oleh === 'admin', 409);

    if ($data['keputusan'] === 'setuju') {
        $barang->update([
            'kebutuhan_mendesak_status' => 'menunggu_pemeriksaan_admin',
            'kebutuhan_mendesak_dikonfirmasi_at' => now(),
            'kebutuhan_mendesak_catatan' => 'Donatur menyetujui usulan melalui akun.',
        ]);
        NotifikasiAdmin::kirim('Donatur menyetujui usulan pemindahan barang', $request->user()->name.' menyetujui usulan untuk barang "'.$barang->judul.'". Admin dapat memeriksa kecocokannya.', '/admin/barang/kelola');
        LogAktivitas::catat('usulan_pemindahan_disetujui_donatur', $barang->judul);
        return back()->with('status', 'Persetujuanmu sudah dicatat. Admin akan memeriksa kecocokan barang sebelum memindahkannya.');
    }

    $barang->update([
        'kebutuhan_mendesak_status' => 'ditolak',
        'kebutuhan_mendesak_catatan' => 'Usulan admin ditolak oleh donatur.',
        'kebutuhan_mendesak_dikonfirmasi_at' => now(),
    ]);
    LogAktivitas::catat('usulan_pemindahan_ditolak_donatur', $barang->judul);

    return back()->with('status', 'Usulan pemindahan ditolak. Barang tetap pada penyaluran semula.');
}

    private function layakLabel($koleksi)
{
    $daftar = $koleksi
        ->filter(fn ($b) => $b->verifikasi === 'disetujui' && $b->status === 'menunggu_ambil')
        ->values();

    abort_if($daftar->isEmpty(), 403, 'Label hanya untuk barang yang sudah disetujui dan belum diambil petugas.');

    return $daftar;
}

public function label(Barang $barang)
{
    $this->izin();
    abort_unless($barang->user_id === auth()->id(), 403);

    return view('donatur.label', [
        'barangs' => $this->layakLabel(Barang::with('kategori')->whereKey($barang->id)->get()),
        'judul'   => $barang->judul,
    ]);
}

public function labelDonasi(Donasi $donasi)
{
    $this->izin();
    abort_unless($donasi->user_id === auth()->id(), 403);

    $barangs = $this->layakLabel($donasi->barangs()->with('kategori')->get());

    return view('donatur.label', [
        'barangs' => $barangs,
        'judul'   => 'Label '.$barangs->count().' barang',
    ]);
}
}
