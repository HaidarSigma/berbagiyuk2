<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\DataMenungguAdmin;

class NotifikasiAdmin
{
    public static function kirim(string $judul, string $pesan, string $url): void
    {
        User::where('role', 'admin')->each(
            fn (User $admin) => $admin->notify(new DataMenungguAdmin($judul, $pesan, $url))
        );
    }
}
