<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanMendesakItem extends Model
{
    protected $fillable = ['nama', 'jumlah_target', 'satuan'];

    protected $casts = [
        'jumlah_target' => 'decimal:2',
    ];

    public function kebutuhanMendesak()
    {
        return $this->belongsTo(KebutuhanMendesak::class);
    }

    public function barangs()
    {
        return $this->hasMany(Barang::class, 'kebutuhan_mendesak_item_id');
    }

    public function barangDisetujui()
    {
        return $this->barangs()
            ->where('verifikasi', 'disetujui')
            ->where('status', '!=', 'ditarik');
    }

    public function barangMenunggu()
    {
        return $this->barangs()
            ->where('verifikasi', 'menunggu')
            ->where('status', '!=', 'ditarik');
    }

    public function barangMasuk()
    {
        return $this->barangs()
            ->whereIn('verifikasi', ['menunggu', 'disetujui'])
            ->where('status', '!=', 'ditarik');
    }

    public function jumlahTerkumpul(): float
    {
        if ($this->relationLoaded('barangDisetujui')) {
            return (float) $this->barangDisetujui->sum(fn (Barang $barang) => (float) $barang->jumlah);
        }

        return (float) $this->barangDisetujui()->sum('jumlah');
    }

    public function jumlahMasuk(): float
    {
        if ($this->relationLoaded('barangMasuk')) {
            return (float) $this->barangMasuk->sum(fn (Barang $barang) => (float) $barang->jumlah);
        }

        return (float) $this->barangMasuk()->sum('jumlah');
    }
}
