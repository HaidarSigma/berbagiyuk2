<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengambilan extends Model
{
    protected $fillable = ['barang_id', 'petugas_id', 'status', 'foto_ambil', 'ditugaskan_at', 'rencana_ambil_at', 'diambil_at', 'jumlah_ditemukan', 'perlu_pemeriksaan', 'alasan_pemeriksaan', 'dilaporkan_at', 'terlambat_diberitahu_at', 'admin_dihubungi_at', 'status_pengalihan', 'pengalihan_diminta_at'];

    protected $casts = ['ditugaskan_at' => 'datetime', 'rencana_ambil_at' => 'datetime', 'diambil_at' => 'datetime', 'jumlah_ditemukan' => 'decimal:2', 'dilaporkan_at' => 'datetime', 'terlambat_diberitahu_at' => 'datetime', 'admin_dihubungi_at' => 'datetime', 'pengalihan_diminta_at' => 'datetime', 'perlu_pemeriksaan' => 'boolean'];

    public function barang() { return $this->belongsTo(Barang::class); }
    public function petugas() { return $this->belongsTo(User::class, 'petugas_id'); }
    public function laporanMasalah() { return $this->hasMany(LaporanMasalah::class); }
}
