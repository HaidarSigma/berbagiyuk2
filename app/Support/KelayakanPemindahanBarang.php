<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\KebutuhanMendesakItem;

class KelayakanPemindahanBarang
{
    public static function alasanTidakLayak(Barang $barang, KebutuhanMendesakItem $target, bool $sedangDitinjau = false): ?string
    {
        $barang->loadMissing('donasi', 'kategori');
        $target->loadMissing('kebutuhanMendesak');

        if ($barang->verifikasi !== 'disetujui' || ! in_array($barang->status, ['menunggu_ambil', 'tersedia'], true)) {
            return 'Barang harus sudah disetujui dan belum sedang disalurkan kepada penerima.';
        }
        if ($barang->kebutuhan_mendesak_item_id || $barang->donasi?->kebutuhan_mendesak_id) {
            return 'Barang ini sudah terhubung ke kampanye kebutuhan mendesak.';
        }
        if ($barang->kebutuhan_mendesak_status && ! in_array($barang->kebutuhan_mendesak_status, ['ditolak'], true)
            && ! ($sedangDitinjau && $barang->kebutuhan_mendesak_status === 'menunggu_pemeriksaan_admin' && (int) $barang->kebutuhan_mendesak_tujuan_id === (int) $target->id)) {
            return 'Sudah ada pengajuan pemindahan yang belum selesai.';
        }
        if ($target->kebutuhanMendesak?->status !== 'mendukung') {
            return 'Kampanye kebutuhan mendesak sudah tidak menerima barang.';
        }
        if (mb_strtolower(trim((string) $barang->satuan)) !== mb_strtolower(trim((string) $target->satuan))) {
            return 'Satuan barang tidak cocok dengan satuan kebutuhan kampanye.';
        }
        if ((float) $barang->jumlah <= 0) {
            return 'Jumlah barang belum valid.';
        }
        if ($barang->sudahKedaluwarsa()) {
            return 'Barang makanan sudah melewati batas konsumsi atau belum memiliki tanggal yang dapat diperiksa.';
        }
        if ($barang->permintaan()->whereIn('status', ['menunggu', 'disetujui'])->exists()) {
            return 'Barang sudah memiliki permintaan penerima yang masih berjalan.';
        }

        return null;
    }
}
