<?php

namespace App\Support;

class TanggalLahirNIK
{
    public static function cocokDengan(string $nik, string $tanggalLahir): bool
    {
        if (! preg_match('/\A[0-9]{16}\z/', $nik)) {
            return false;
        }

        $hariNikAsli = (int) substr($nik, 6, 2);
        if (($hariNikAsli < 1 || $hariNikAsli > 31) && ($hariNikAsli < 41 || $hariNikAsli > 71)) {
            return false;
        }

        $hariNik = $hariNikAsli > 40 ? $hariNikAsli - 40 : $hariNikAsli;
        $tanggalNik = sprintf(
            '%02d-%02d-%02d',
            $hariNik,
            (int) substr($nik, 8, 2),
            (int) substr($nik, 10, 2)
        );
        $tanggalLahirNIK = substr($tanggalLahir, 8, 2).'-'.substr($tanggalLahir, 5, 2).'-'.substr($tanggalLahir, 2, 2);

        return $tanggalNik === $tanggalLahirNIK;
    }
}
