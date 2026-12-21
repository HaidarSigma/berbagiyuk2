<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permintaan extends Model
{
    use HasFactory;

    public const BATAS_JAM_TUNGGU = 24;

    protected $table = 'permintaans';
    protected $fillable = ['barang_id', 'penerima_id', 'pesan', 'catatan_pengantaran', 'status', 'alasan_tolak'];

    public function barang() { return $this->belongsTo(Barang::class); }
    public function penerima() { return $this->belongsTo(User::class, 'penerima_id'); }
    public function tugas() { return $this->hasOne(Tugas::class); }
    public function laporanMasalah() { return $this->hasMany(LaporanMasalah::class)->latest(); }
}
