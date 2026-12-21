<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    protected $table = 'tugas';

    protected $fillable = ['permintaan_id', 'petugas_id', 'status', 'kode_serah', 'foto_ambil', 'foto_serah', 'foto_serah_tambahan', 'status_bukti_serah', 'alasan_foto_serah_ulang', 'catatan', 'kode_salah', 'ditugaskan_at', 'diambil_at', 'selesai_at', 'pengantaran_perlu_ditinjau', 'alasan_pengantaran_gagal', 'pengantaran_dilaporkan_at', 'usulan_jadwal_ulang_at', 'jadwal_ulang_at', 'perkiraan_tiba_mulai_at', 'perkiraan_tiba_sampai_at'];

    protected $casts = [
        'kode_serah'    => 'encrypted',
        'ditugaskan_at' => 'datetime',
        'diambil_at'    => 'datetime',
        'selesai_at'    => 'datetime',
        'pengantaran_perlu_ditinjau' => 'boolean',
        'pengantaran_dilaporkan_at' => 'datetime',
        'usulan_jadwal_ulang_at' => 'datetime',
        'jadwal_ulang_at' => 'datetime',
        'foto_serah_tambahan' => 'array',
        'perkiraan_tiba_mulai_at' => 'datetime',
        'perkiraan_tiba_sampai_at' => 'datetime',
    ];

    public function permintaan() { return $this->belongsTo(Permintaan::class); }
    public function petugas() { return $this->belongsTo(User::class, 'petugas_id'); }

    public function fotoSerahSemua(): array
    {
        return array_values(array_filter(array_merge([$this->foto_serah], $this->foto_serah_tambahan ?? [])));
    }

 // Jarak garis lurus dari posko (atau dari donatur bila posko belum diisi) ke penerima, dalam km
public function jarakKm(): ?float
{
    $b = $this->permintaan->barang;
    $p = $this->permintaan->penerima;

    $lat = config('posko.latitude') ?? $b->latitude;
    $lng = config('posko.longitude') ?? $b->longitude;
    if (! $lat || ! $p->latitude) {
        return null;
    }

    $dLat = deg2rad((float) $p->latitude - (float) $lat);
    $dLng = deg2rad((float) $p->longitude - (float) $lng);
    $a = sin($dLat / 2) ** 2
       + cos(deg2rad((float) $lat)) * cos(deg2rad((float) $p->latitude)) * sin($dLng / 2) ** 2;

    return round(2 * 6371 * asin(sqrt($a)), 1);
}
}
