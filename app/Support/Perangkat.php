<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Perangkat
{
    public static function label(?string $ua): string
    {
        $ua = (string) $ua;

        $browser = match (true) {
            str_contains($ua, 'Edg/')                              => 'Edge',
            str_contains($ua, 'OPR/')                              => 'Opera',
            str_contains($ua, 'Firefox/')                          => 'Firefox',
            str_contains($ua, 'Chrome/'), str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/')                           => 'Safari',
            default                                                => 'Browser tidak dikenal',
        };

        $os = match (true) {
            str_contains($ua, 'Windows')                                => 'Windows',
            str_contains($ua, 'Android')                                => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad')      => 'iOS',
            str_contains($ua, 'Mac OS')                                 => 'macOS',
            str_contains($ua, 'Linux')                                  => 'Linux',
            default                                                     => 'sistem tidak dikenal',
        };

        return "{$browser} di {$os}";
    }

    public static function seluler(?string $ua): bool
    {
        return (bool) preg_match('/Android|iPhone|iPad|Mobile/i', (string) $ua);
    }

    // Mencatat perangkat saat login. Mengembalikan true bila perangkat ini baru DAN akun sudah pernah dipakai di perangkat lain.
    public static function catatLogin($u, $r): bool
    {
        $label = self::label($r->userAgent());
        $sidik = hash('sha256', $u->id.'|'.$label);
        $milik = DB::table('perangkat_dikenal')->where('user_id', $u->id);

        $punyaLain = (clone $milik)->exists();

        if ((clone $milik)->where('sidik', $sidik)->exists()) {
            (clone $milik)->where('sidik', $sidik)->update(['ip' => $r->ip(), 'terakhir_at' => now()]);
            return false;
        }

        DB::table('perangkat_dikenal')->insert([
            'user_id'     => $u->id,
            'sidik'       => $sidik,
            'label'       => $label,
            'ip'          => $r->ip(),
            'pertama_at'  => now(),
            'terakhir_at' => now(),
        ]);

        return $punyaLain;
    }
}