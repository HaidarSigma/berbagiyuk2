<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// KebutuhanMendesak.php
class KebutuhanMendesak extends Model
{
    use HasFactory;

    protected $table = 'kebutuhan_mendesaks';
    protected $fillable = ['judul', 'keterangan', 'lokasi', 'foto', 'status'];

    public function donasis() { return $this->hasMany(Donasi::class); }

    public function items()
    {
        return $this->hasMany(KebutuhanMendesakItem::class);
    }

    public function perbaruiStatusProgres(): void
    {
        $items = $this->items()
            ->withSum('barangDisetujui as jumlah_terkumpul', 'jumlah')
            ->get();

        if ($items->isEmpty()) {
            return;
        }

        $semuaTerpenuhi = $items->every(
            fn (KebutuhanMendesakItem $item) => (float) $item->jumlah_terkumpul >= (float) $item->jumlah_target
        );
        $status = $semuaTerpenuhi ? 'selesai' : 'mendukung';

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }
}