<?php

namespace App\Support;

use App\Models\LogAktivitas;
use App\Models\PeringatanKeamanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Pantau
{
    private static ?string $kolomIp = null;

    private static bool $kolomIpDicek = false;

    private static function gagal()
    {
        return LogAktivitas::where(fn ($q) => $q
            ->where('aksi', 'like', '%gagal%')
            ->orWhere('aksi', 'like', '%salah%')
            ->orWhere('aksi', 'like', '%terkunci%'));
    }

    private static function kolomIp(): ?string
    {
        if (! self::$kolomIpDicek) {
            self::$kolomIp = collect(['ip', 'ip_address', 'alamat_ip'])
                ->first(fn ($k) => Schema::hasColumn('log_aktivitas', $k));
            self::$kolomIpDicek = true;
        }

        return self::$kolomIp;
    }

    // Dipanggil setiap ada baris baru di Log Aktivitas
    public static function periksa(LogAktivitas $log): void
    {
        try {
            $aksi = (string) $log->aksi;
            if (! Str::contains($aksi, ['gagal', 'salah', 'terkunci'])) {
                return;
            }

            if ($aksi === 'login_gagal') {
                try {
                    self::peringatkanPengguna($log);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            if ($aksi === 'login_gagal_dibatasi') {
                self::peringatanLoginDibatasi($log);

                return;
            }

            // 1. Lonjakan percobaan gagal secara keseluruhan
            $percobaan = self::gagal()->where('created_at', '>=', now()->subMinutes(10));
            $n = $percobaan->count();
            if ($n >= 10) {
                self::angkat(
                    'lonjakan_gagal',
                    "{$n} percobaan gagal (login, PIN, atau kode) dalam 10 menit terakhir.",
                    $n,
                    self::akunTerkait(clone $percobaan)
                );
            }

            // 2. Banyak PIN terkunci
            if ($aksi === 'pin_terkunci') {
                $percobaanTerkunci = LogAktivitas::where('aksi', 'pin_terkunci')->where('created_at', '>=', now()->subHour());
                $k = $percobaanTerkunci->count();
                if ($k >= 3) {
                    self::angkat(
                        'banyak_terkunci',
                        "{$k} kali PIN terkunci dalam 1 jam terakhir.",
                        $k,
                        self::akunTerkait(clone $percobaanTerkunci)
                    );
                }
            }

            // 3. Satu alamat IP (bila log menyimpan IP)
            $kolom = self::kolomIp();
            if ($kolom && $log->{$kolom}) {
                $percobaanIp = self::gagal()->where($kolom, $log->{$kolom})->where('created_at', '>=', now()->subMinutes(10));
                $i = $percobaanIp->count();
                if ($i >= 8) {
                    self::angkat(
                        'satu_ip',
                        "{$i} percobaan gagal dari satu alamat IP ({$log->{$kolom}}) dalam 10 menit.",
                        $i,
                        self::akunTerkait(clone $percobaanIp)
                    );
                }
            }
        } catch (\Throwable $e) {
            report($e);   // pemantauan tidak boleh mengganggu pencatatan log
        }
    }

    private static function peringatkanPengguna(LogAktivitas $log): void
    {
        $awalan = 'Email: ';
        if (! $log->ip || ! str_starts_with((string) $log->keterangan, $awalan)) {
            return;
        }

        $email = mb_strtolower(trim(substr($log->keterangan, strlen($awalan))));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereNotNull('email_verified_at')
            ->first();

        if (! $user) {
            return;
        }

        $jumlah = LogAktivitas::where('aksi', 'login_gagal')
            ->where('ip', $log->ip)
            ->whereRaw('LOWER(keterangan) = ?', ['email: '.mb_strtolower($user->email)])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();

        if ($jumlah < 8) {
            return;
        }

        $kunci = 'peringatan-login-gagal:'.$user->id;
        $cache = Cache::store('file');
        if (! $cache->add($kunci, true, 30 * 60)) {
            return;
        }

        $userId = $user->id;
        $ip = $log->ip;
        dispatch(function () use ($userId, $ip, $kunci) {
            try {
                $akun = User::find($userId);
                if (! $akun) {
                    Cache::store('file')->forget($kunci);

                    return;
                }

                $waktu = now()->format('d-m-Y H:i:s');
                $tautanReset = url('/lupa?tujuan=password');
                Mail::raw(
                    "Kami mendeteksi 8 percobaan masuk yang gagal ke akun BerbagiYuk kamu dalam 10 menit.\n\n"
                    ."Waktu: {$waktu}\nAlamat IP: {$ip}\n\n"
                    ."Jika ini kamu, pastikan kata sandi yang dimasukkan benar. Jika bukan kamu, segera atur ulang kata sandi melalui tautan ini:\n{$tautanReset}\n\n"
                    .'Jangan pernah membagikan kata sandi atau kode verifikasi kepada siapa pun.',
                    fn ($m) => $m->to($akun->email)->subject('Peringatan keamanan akun BerbagiYuk')
                );
            } catch (\Throwable $e) {
                Cache::store('file')->forget($kunci);
                report($e);
            }
        })->afterResponse();
    }

    private static function akunTerkait(Builder $percobaan): array
    {
        $userIds = [];
        $emails = [];

        foreach ($percobaan->get(['user_id', 'keterangan']) as $log) {
            if ($log->user_id) {
                $userIds[] = (int) $log->user_id;
            }

            if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', (string) $log->keterangan, $cocok)) {
                $emails = array_merge($emails, array_map(fn ($email) => mb_strtolower($email), $cocok[0]));
            }
        }

        $userIds = array_values(array_unique($userIds));
        $emails = array_values(array_unique($emails));

        if (! $userIds && ! $emails) {
            return [];
        }

        $pengguna = User::query()->where(function (Builder $query) use ($userIds, $emails) {
            if ($userIds) {
                $query->whereIn('id', $userIds);
            }

            if ($emails) {
                $placeholder = implode(', ', array_fill(0, count($emails), '?'));
                $kondisiEmail = "LOWER(email) IN ({$placeholder})";

                if ($userIds) {
                    $query->orWhereRaw($kondisiEmail, $emails);
                } else {
                    $query->whereRaw($kondisiEmail, $emails);
                }
            }
        })->orderBy('name')->orderBy('email')->get(['name', 'email']);

        return $pengguna->map(fn (User $user) => [
            'name' => $user->name,
            'email' => $user->email,
        ])->all();
    }

    private static function peringatanLoginDibatasi(LogAktivitas $log): void
    {
        $email = mb_strtolower(trim(substr((string) $log->keterangan, strlen('Email: '))));
        $email = mb_substr($email, 0, 120);
        $ip = $log->ip ?: 'tidak diketahui';
        $pesan = "Batas login terlampaui (5 percobaan per menit). Email dicoba: {$email}; IP: {$ip}.";
        $akunTerkait = self::akunTerkait(LogAktivitas::whereKey($log->getKey()));

        self::angkat('login_dibatasi', $pesan, 5, $akunTerkait, true);
    }

    private static function angkat(string $jenis, string $pesan, int $jumlah, array $akunTerkait = [], bool $deduplikasiPesan = false): void
    {
        // Jenis yang sama tidak diulang dalam 30 menit
        $peringatanSama = PeringatanKeamanan::where('jenis', $jenis)->where('created_at', '>=', now()->subMinutes(30));
        if ($deduplikasiPesan) {
            $peringatanSama->where('pesan', $pesan);
        }

        if ($peringatanSama->exists()) {
            return;
        }

        PeringatanKeamanan::create([
            'jenis' => $jenis,
            'pesan' => $pesan,
            'jumlah' => $jumlah,
            'akun_terkait' => $akunTerkait ?: null,
        ]);

        // Email dikirim setelah respons selesai supaya tidak memperlambat permintaan
        dispatch(function () use ($pesan) {
            foreach (User::where('role', 'admin')->where('aktif', true)->pluck('email') as $email) {
                try {
                    Mail::raw("[BerbagiYuk] Peringatan keamanan\n\n{$pesan}\n\nPeriksa Log Aktivitas di panel admin.", fn ($m) => $m
                        ->to($email)->subject('Peringatan keamanan BerbagiYuk'));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        })->afterResponse();
    }
}
