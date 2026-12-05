<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PeriodeGrafik
{
    public static function pilihan(): array
    {
        return [
            '7_hari' => '7 hari',
            '30_hari' => '30 hari',
            'bulan_ini' => 'Bulan ini',
            '12_bulan' => '12 bulan terakhir',
        ];
    }

    public static function konfigurasi($pilihan): array
    {
        $pilihan = $pilihan ?? '7_hari';
        abort_unless(is_string($pilihan) && array_key_exists($pilihan, self::pilihan()), 422, 'Periode grafik tidak valid.');

        $hariIni = now()->startOfDay();
        $sampai = now()->endOfDay();

        switch ($pilihan) {
            case '7_hari':
                $mulai = $hariIni->copy()->subDays(6);
                $unit = 'hari';
                $label = '7 hari terakhir';
                break;
            case '30_hari':
                $mulai = $hariIni->copy()->subDays(29);
                $unit = 'hari';
                $label = '30 hari terakhir';
                break;
            case 'bulan_ini':
                $mulai = $hariIni->copy()->startOfMonth();
                $unit = 'hari';
                $label = 'Bulan ini';
                break;
            case '12_bulan':
                $mulai = $hariIni->copy()->startOfMonth()->subMonths(11);
                $unit = 'bulan';
                $label = '12 bulan terakhir';
                break;
        }

        $bucket = collect();
        $tanggal = $mulai->copy()->startOfDay();
        $akhirBucket = $sampai->copy()->startOfDay();

        if ($unit === 'bulan') {
            $tanggal->startOfMonth();
            $akhirBucket->startOfMonth();

            while ($tanggal->lte($akhirBucket)) {
                $bucket->push([
                    'key' => $tanggal->format('Y-m'),
                    'label' => $tanggal->locale('id')->isoFormat('MMM YY'),
                ]);
                $tanggal->addMonth();
            }
        } else {
            while ($tanggal->lte($akhirBucket)) {
                $bucket->push([
                    'key' => $tanggal->toDateString(),
                    'label' => $tanggal->format('d/m'),
                ]);
                $tanggal->addDay();
            }
        }

        return [
            'key' => $pilihan,
            'label' => $label,
            'unit' => $unit,
            'mulai' => $mulai,
            'sampai' => $sampai,
            'bucket' => $bucket,
        ];
    }

    public static function jumlahPerBucket(Collection $jumlahPerHari, array $bucket, string $unit): int
    {
        if ($unit === 'hari') {
            return (int) $jumlahPerHari->get($bucket['key'], 0);
        }

        return (int) $jumlahPerHari
            ->filter(fn ($jumlah, $tanggal) => str_starts_with((string) $tanggal, $bucket['key']))
            ->sum();
    }
}
