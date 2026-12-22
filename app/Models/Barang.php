<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Barang extends Model
{
    use HasFactory;

    const JENIS = [
        'keluarga_kurang_mampu' => 'Keluarga kurang mampu',
        'panti_yayasan'         => 'Panti asuhan / yayasan',
        'korban_bencana'        => 'Korban bencana',
        'pelajar'               => 'Pelajar',
    ];

    protected $fillable = ['user_id', 'kategori_id', 'judul', 'deskripsi', 'kondisi', 'jumlah', 'satuan', 'tanggal_kedaluwarsa', 'cara_penyimpanan', 'syarat_penerima', 'lokasi', 'latitude', 'longitude', 'foto', 'status', 'verifikasi', 'alasan_tolak', 'alasan_ditarik', 'donasi_id', 'kebutuhan_mendesak_item_id', 'kebutuhan_mendesak_tujuan_id', 'kebutuhan_mendesak_status', 'kebutuhan_mendesak_diajukan_oleh', 'kebutuhan_mendesak_catatan', 'kebutuhan_mendesak_dikonfirmasi_at'];

    public function donasi() { return $this->belongsTo(Donasi::class); }
    public function kebutuhanMendesakItem() { return $this->belongsTo(KebutuhanMendesakItem::class); }
    public function kebutuhanMendesakTujuan() { return $this->belongsTo(KebutuhanMendesakItem::class, 'kebutuhan_mendesak_tujuan_id'); }

    protected $casts = [
        'syarat_penerima' => 'array',
        'jumlah' => 'decimal:2',
        'tanggal_kedaluwarsa' => 'date',
        'kebutuhan_mendesak_dikonfirmasi_at' => 'datetime',
        'latitude' => 'encrypted',
        'longitude' => 'encrypted',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function kategori() { return $this->belongsTo(Kategori::class); }
    public function permintaan() { return $this->hasMany(Permintaan::class); }
    public function pengambilan() { return $this->hasOne(Pengambilan::class); }

    public function isMakanan(): bool
    {
        return $this->kategori?->nama === 'Makanan & Minuman';
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->isMakanan()
            && (! $this->tanggal_kedaluwarsa || $this->tanggal_kedaluwarsa->lt(today()));
    }

    public function scopeBelumKedaluwarsaMakanan($query)
    {
        return $query->where(function ($barang) {
            $barang->whereDoesntHave('kategori', fn ($kategori) => $kategori->where('nama', 'Makanan & Minuman'))
                ->orWhereHas('kategori', fn ($kategori) => $kategori
                    ->where('nama', 'Makanan & Minuman')
                    ->whereDate('barangs.tanggal_kedaluwarsa', '>=', today()));
        });
    }

    public function labelKondisi(): string
    {
        if (! $this->isMakanan()) {
            return $this->kondisi;
        }

        return [
            'Baru' => 'Kemasan utuh',
            'Layak Pakai' => 'Layak konsumsi',
        ][$this->kondisi] ?? $this->kondisi;
    }

    public function jumlahLabel(): ?string
    {
        if ($this->jumlah === null || ! $this->satuan) {
            return null;
        }

        $jumlah = rtrim(rtrim(number_format((float) $this->jumlah, 2, ',', '.'), '0'), ',');

        return $jumlah.' '.$this->satuan;
    }

    public function medias() { return $this->hasMany(BarangMedia::class)->orderBy('urutan'); }
    public function fotos() { return $this->hasMany(BarangMedia::class)->where('jenis', 'foto')->orderBy('urutan'); }
    public function video() { return $this->hasOne(BarangMedia::class)->where('jenis', 'video'); }

    public function syarat(): array
    {
        return $this->syarat_penerima ?: array_keys(self::JENIS);
    }

    // [boleh mengajukan?, pesan alasan jika tidak]
    public function statusPengajuan(?User $u): array
    {
        if (! $u) return [false, 'Masuk dengan akun penerima untuk mengajukan permintaan.'];
        if ($u->role !== 'penerima') return [false, 'Hanya akun penerima yang dapat mengajukan permintaan.'];
        if ($u->status_penerima !== 'disetujui') return [false, 'Akunmu belum terverifikasi sebagai penerima.'];
        if (! in_array($u->jenis_penerima, $this->syarat())) return [false, 'Barang ini diperuntukkan bagi penerima dengan jenis lain.'];
        return [true, null];
    }
    protected static function booted(): void
{
    static::creating(function (Barang $b) {
        $b->token ??= 'BY-'.Str::upper(Str::random(24));
    });
}
}
