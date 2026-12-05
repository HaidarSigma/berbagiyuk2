<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\TugasBaruPetugas;

class NotifikasiPetugas
{
    public static function kirim(string $judul, string $pesan, string $url): void
    {
        User::where('role', 'petugas')->each(
            fn (User $petugas) => $petugas->notify(new TugasBaruPetugas($judul, $pesan, $url))
        );
    }
}
