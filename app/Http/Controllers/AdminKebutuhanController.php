<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KebutuhanMendesak;
use App\Models\KebutuhanMendesakItem;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Support\Gambar;

class AdminKebutuhanController extends Controller
{
    private function tautkanBarangLama(KebutuhanMendesak $kebutuhan, KebutuhanMendesakItem $item): void
    {
        Barang::whereNull('kebutuhan_mendesak_item_id')
            ->whereIn('donasi_id', $kebutuhan->donasis()->select('id'))
            ->whereRaw('LOWER(TRIM(judul)) = ?', [strtolower(trim($item->nama))])
            ->whereRaw('LOWER(TRIM(satuan)) = ?', [strtolower(trim($item->satuan))])
            ->update(['kebutuhan_mendesak_item_id' => $item->id]);
    }

    private function cekItemDuplikat(array $items): void
    {
        $kunci = array_map(
            fn ($item) => strtolower(trim($item['nama'])).'|'.strtolower(trim($item['satuan'])),
            $items
        );

        if (count($kunci) !== count(array_unique($kunci))) {
            throw ValidationException::withMessages([
                'items' => 'Nama dan satuan barang kebutuhan tidak boleh duplikat dalam satu kampanye.',
            ]);
        }
    }

    private function aturan(): array
    {
        return [
            'judul'      => 'required|string|max:150',
            'keterangan' => 'nullable|string|max:255',
            'lokasi'     => 'required|string|max:100',
            'foto'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'items' => 'required|array|min:1|max:20',
            'items.*.id' => 'nullable|integer',
            'items.*.nama' => 'required|string|max:150',
            'items.*.jumlah_target' => 'required|numeric|gt:0|decimal:0,2|max:99999999.99',
            'items.*.satuan' => 'required|string|max:30',
        ];
    }

    public function index()
    {
        return view('admin.kebutuhan', [
            'daftar' => KebutuhanMendesak::with('items.barangMasuk')->latest()->paginate(15),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate($this->aturan());
        $this->cekItemDuplikat($data['items']);
        $foto = $r->hasFile('foto') ? Gambar::simpan($r->file('foto'), 'kebutuhan') : null;

        $kebutuhan = DB::transaction(function () use ($data, $foto) {
            $kebutuhan = KebutuhanMendesak::create([
                'judul' => $data['judul'],
                'keterangan' => $data['keterangan'] ?? null,
                'lokasi' => $data['lokasi'],
                'foto' => $foto,
                'status' => 'mendukung',
            ]);

            foreach ($data['items'] as $item) {
                $itemKebutuhan = $kebutuhan->items()->create([
                    'nama' => $item['nama'],
                    'jumlah_target' => $item['jumlah_target'],
                    'satuan' => $item['satuan'],
                ]);
                $this->tautkanBarangLama($kebutuhan, $itemKebutuhan);
            }

            return $kebutuhan;
        });
        LogAktivitas::catat('kebutuhan_ditambah', $kebutuhan->judul);

        return back()->with('status', 'Kebutuhan dan target barang berhasil ditambahkan.');
    }

    public function update(Request $r, KebutuhanMendesak $kebutuhan)
    {
        $data = $r->validate($this->aturan());
        $this->cekItemDuplikat($data['items']);
        $idItem = collect($data['items'])->pluck('id')->filter()->map(fn ($id) => (int) $id);

        if ($idItem->count() !== $idItem->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Data kebutuhan barang duplikat. Muat ulang halaman lalu coba lagi.',
            ]);
        }

        foreach ($idItem as $id) {
            if (! $kebutuhan->items()->whereKey($id)->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Kebutuhan barang tidak cocok dengan kampanye ini. Muat ulang halaman lalu coba lagi.',
                ]);
            }
        }

        if ($r->hasFile('foto')) {
            if ($kebutuhan->foto) {
                Storage::disk('public')->delete($kebutuhan->foto);
            }
            $data['foto'] = Gambar::simpan($r->file('foto'), 'kebutuhan');
        } else {
            unset($data['foto']);
        }

        DB::transaction(function () use ($data, $idItem, $kebutuhan) {
            $perubahan = [
                'judul' => $data['judul'],
                'keterangan' => $data['keterangan'] ?? null,
                'lokasi' => $data['lokasi'],
            ];
            if (isset($data['foto'])) {
                $perubahan['foto'] = $data['foto'];
            }
            $kebutuhan->update($perubahan);

            $yangDihapus = $idItem->isEmpty()
                ? $kebutuhan->items()->get()
                : $kebutuhan->items()->whereNotIn('id', $idItem)->get();

            foreach ($yangDihapus as $item) {
                if ($item->barangs()->exists()) {
                    throw ValidationException::withMessages([
                        'items' => "Kebutuhan '{$item->nama}' tidak bisa dihapus karena sudah memiliki donasi. Ubah targetnya saja.",
                    ]);
                }

                $item->delete();
            }

            foreach ($data['items'] as $itemData) {
                $id = $itemData['id'] ?? null;
                $nilai = [
                    'nama' => $itemData['nama'],
                    'jumlah_target' => $itemData['jumlah_target'],
                    'satuan' => $itemData['satuan'],
                ];

                if ($id) {
                    $item = $kebutuhan->items()->whereKey($id)->firstOrFail();
                    if ($item->barangs()->exists() && strtolower($item->satuan) !== strtolower($nilai['satuan'])) {
                        throw ValidationException::withMessages([
                            'items' => "Satuan kebutuhan '{$item->nama}' tidak bisa diubah setelah donasi masuk.",
                        ]);
                    }
                    $item->update($nilai);
                } else {
                    $item = $kebutuhan->items()->create($nilai);
                }
                $this->tautkanBarangLama($kebutuhan, $item);
            }

            $kebutuhan->perbaruiStatusProgres();
        });
        LogAktivitas::catat('kebutuhan_diubah', $kebutuhan->judul);

        return back()->with('status', 'Kebutuhan dan target barang diperbarui.');
    }

    public function hapus(KebutuhanMendesak $kebutuhan)
    {
        if ($kebutuhan->foto) {
            Storage::disk('public')->delete($kebutuhan->foto);
        }
        LogAktivitas::catat('kebutuhan_dihapus', $kebutuhan->judul);
        $kebutuhan->delete();

        return back()->with('status', 'Kebutuhan dihapus.');
    }
}