<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index(Request $r)
    {
        $query = Barang::with('kategori', 'donasi.kebutuhanMendesak')
            ->where('status', 'tersedia')->where('verifikasi', 'disetujui')
            ->belumKedaluwarsaMakanan()
            ->whereNull('kebutuhan_mendesak_item_id')
            ->whereDoesntHave('donasi', fn ($q) => $q->whereNotNull('kebutuhan_mendesak_id'))
            ->whereDoesntHave('permintaan', fn ($q) => $q->where('status', 'menunggu'));

        $barang = $query
            ->when($r->q, fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('judul', 'like', "%{$kata}%")
                ->orWhere('deskripsi', 'like', "%{$kata}%")
                ->orWhere('lokasi', 'like', "%{$kata}%")))
            ->when($r->kategori, fn ($q, $k) => $q->where('kategori_id', $k))
            ->when($r->kondisi, fn ($q, $k) => $q->where('kondisi', $k))
            ->latest()->paginate(12)->withQueryString();

        return view('cari', ['barang' => $barang, 'kategori' => Kategori::all()]);
    }

    public function show(Barang $barang)
    {
        $barang->loadMissing('kategori');
        abort_if($barang->sudahKedaluwarsa(), 404);
        abort_unless($barang->status === 'tersedia' && $barang->verifikasi === 'disetujui', 404);
        $permintaanMenunggu = $barang->permintaan()->where('status', 'menunggu')->first();
        if ($permintaanMenunggu) {
            $u = request()->user();
            $bolehLihatDitahan = $u && (
                $u->id === $permintaanMenunggu->penerima_id
                || in_array($u->role, ['admin', 'petugas'], true)
                || ($u->role === 'donatur' && $u->id === $barang->user_id)
            );
            abort_unless($bolehLihatDitahan, 404);
        }
        $barang->loadMissing('donasi', 'kebutuhanMendesakItem');
        $barangKampanye = $barang->donasi?->kebutuhan_mendesak_id || $barang->kebutuhan_mendesak_item_id;
        $u = request()->user();
        $bolehLihatBarangKampanye = $u
            && ($u->role === 'admin'
                || $u->role === 'petugas'
                || ($u->role === 'donatur' && $barang->user_id === $u->id));
        abort_if($barangKampanye && ! $bolehLihatBarangKampanye, 404);

        return view('detail', [
            'barang' => $barang->load('kategori', 'user', 'fotos', 'video', 'donasi.kebutuhanMendesak'),
            'permintaanMenunggu' => $permintaanMenunggu,
        ]);
    }
}
