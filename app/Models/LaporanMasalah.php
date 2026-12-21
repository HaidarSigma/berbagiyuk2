<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LaporanMasalah extends Model
{
    protected $table = 'laporan_masalah';

    protected $fillable = [
        'permintaan_id', 'pengambilan_id', 'pelapor_id', 'ditugaskan_ke', 'kategori', 'pesan', 'status',
        'foto_path', 'video_path', 'foto_tindak_lanjut_path', 'tanggapan', 'ditangani_oleh', 'ditangani_at',
    ];

    protected $casts = ['ditangani_at' => 'datetime'];

    public function getKodeTiketAttribute(): string
    {
        $tanggal = $this->created_at?->format('Ymd') ?? '00000000';

        return sprintf('LAP-%s-%06d', $tanggal, $this->getKey());
    }

    public const KATEGORI_PERAN = [
        'donatur' => [
            'barang_belum_dijemput' => 'Barang belum dijemput',
            'kendala_penjemputan' => 'Kendala saat penjemputan',
            'status_donasi_tidak_sesuai' => 'Status donasi tidak sesuai',
            'barang_rusak_saat_dijemput' => 'Barang bermasalah saat dijemput',
            'lainnya' => 'Masalah lainnya',
        ],
        'penerima' => [
            'barang_tidak_sesuai' => 'Barang tidak sesuai',
            'pengiriman_terlambat' => 'Pengiriman terlambat',
            'petugas_sulit_dihubungi' => 'Petugas sulit dihubungi',
            'bukti_serah_bermasalah' => 'Masalah bukti serah terima',
            'lainnya' => 'Masalah lainnya',
        ],
        'petugas' => [
            'penerima_sulit_dihubungi' => 'Penerima sulit dihubungi',
            'alamat_tidak_ditemukan' => 'Alamat penerima tidak ditemukan',
            'kendala_pengantaran' => 'Kendala saat pengantaran',
            'bukti_serah_bermasalah' => 'Masalah bukti serah terima',
            'lainnya' => 'Masalah lainnya',
        ],
    ];

    public static function kategoriUntuk(string $role): array
    {
        return self::KATEGORI_PERAN[$role] ?? [];
    }

    public static function kategoriDonaturSesuaiKonteks(string $konteks): array
    {
        return $konteks === 'pengambilan'
            ? array_intersect_key(self::kategoriUntuk('donatur'), array_flip([
                'barang_belum_dijemput', 'kendala_penjemputan', 'barang_rusak_saat_dijemput', 'lainnya',
            ]))
            : array_intersect_key(self::kategoriUntuk('donatur'), array_flip(['status_donasi_tidak_sesuai', 'lainnya']));
    }

    public static function labelKategori(string $kategori): string
    {
        foreach (self::KATEGORI_PERAN as $daftar) {
            if (isset($daftar[$kategori])) return $daftar[$kategori];
        }

        return $kategori;
    }

    public function permintaan() { return $this->belongsTo(Permintaan::class); }
    public function pengambilan() { return $this->belongsTo(Pengambilan::class); }
    public function barangTerkait() { return $this->permintaan?->barang ?? $this->pengambilan?->barang; }
    public function pelapor() { return $this->belongsTo(User::class, 'pelapor_id'); }
    public function penangan() { return $this->belongsTo(User::class, 'ditangani_oleh'); }
    public function petugasDitugaskan() { return $this->belongsTo(User::class, 'ditugaskan_ke'); }

    protected static function booted(): void
    {
        static::deleting(function (self $laporan) {
            Storage::disk('local')->delete(array_filter([$laporan->foto_path, $laporan->video_path, $laporan->foto_tindak_lanjut_path]));
        });
    }
}
