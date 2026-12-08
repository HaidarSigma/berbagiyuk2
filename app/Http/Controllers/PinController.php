<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PinController extends Controller
{
    const BATAS_SALAH = 5;
    const MENIT_KUNCI = 15;

    // Menyiapkan notif selamat datang dan mencatat login yang sudah lengkap
    private function sambut($u, bool $baru = false): void
    {
        $jam = now()->hour;
        $waktu = match (true) {
            $jam >= 4 && $jam < 11  => 'pagi',
            $jam >= 11 && $jam < 15 => 'siang',
            $jam >= 15 && $jam < 18 => 'sore',
            default                 => 'malam',
        };
        $nama = Str::before($u->name, ' ');

        $info = $baru ? 'Akunmu sudah siap dipakai.' : null;
        if (! $baru) {
            $sebelumnya = LogAktivitas::where('user_id', $u->id)->where('aksi', 'login_berhasil')->latest('created_at')->first();
            if ($sebelumnya) {
                $info = 'Terakhir masuk: '.$sebelumnya->created_at->locale('id')->translatedFormat('d M Y, H:i');
            }
        }

        LogAktivitas::catat('login_berhasil', null, $u->id);

        if (\App\Support\Perangkat::catatLogin($u, request())) {
    $label = \App\Support\Perangkat::label(request()->userAgent());
    $ip    = request()->ip();
    $email = $u->email;

    // Dikirim setelah respons selesai supaya login tidak tertahan bila SMTP lambat
    dispatch(function () use ($email, $label, $ip) {
        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Ada login baru ke akun BerbagiYuk-mu.\n\nPerangkat: {$label}\nAlamat IP: {$ip}\nWaktu: ".now()->format('d M Y H:i')
                ."\n\nKalau ini kamu, abaikan pesan ini. Kalau bukan, buka Pengaturan lalu Keamanan Sesi, keluarkan perangkat itu, dan segera ganti password dan PIN.",
                fn ($m) => $m->to($email)->subject('Login baru ke akun BerbagiYuk')
            );
        } catch (\Throwable $e) {
            report($e);
        }
    })->afterResponse();
}
        session()->put('selamat', [
            'judul' => $baru ? "Selamat datang di BerbagiYuk, {$nama}!" : "Selamat {$waktu}, {$nama}!",
            'info'  => $info,
        ]);
    }

    public function formBuat()
    {
        return auth()->user()->pin ? redirect('/') : view('auth.pin-buat');
    }

    public function buat(Request $r)
    {
        $r->validate(['pin' => 'required|digits:6|confirmed']);
        $u = $r->user();
        $u->forceFill(['pin' => Hash::make($r->pin)])->save();
        $r->session()->put('pin_ok', true);
        $r->session()->put('sesi_versi', (int) $u->sesi_versi);
        $this->sambut($u, true);

        return redirect($this->tujuanSetelahPin($u));
    }

    public function formMasuk()
    {
        $u = auth()->user();
        if (! $u->pin) {
            return redirect('/pin/buat');
        }

        $sisa = $u->pin_terkunci_sampai && now()->lt($u->pin_terkunci_sampai)
            ? max(0, $u->pin_terkunci_sampai->timestamp - now()->timestamp)
            : 0;

        return view('auth.pin-masuk', ['sisa' => $sisa]);
    }

    public function masuk(Request $r)
    {
        $r->validate(['pin' => 'required|digits:6']);
        $u = $r->user();

        // Sedang dikunci: tidak diproses sama sekali
        if ($u->pin_terkunci_sampai && now()->lt($u->pin_terkunci_sampai)) {
            LogAktivitas::catat('pin_terkunci', 'Percobaan saat akun terkunci');
            return redirect('/pin/masuk');
        }

        if (Hash::check($r->pin, $u->pin)) {
            $u->forceFill(['pin_percobaan' => 0, 'pin_terkunci_sampai' => null])->save();
            $r->session()->put('pin_ok', true);
            $r->session()->put('sesi_versi', (int) $u->sesi_versi);
            $this->sambut($u);

            return redirect($this->tujuanSetelahPin($u));
        }

        $u->pin_percobaan++;
        $terkunci = $u->pin_percobaan >= self::BATAS_SALAH;

        if ($terkunci) {
            $u->pin_percobaan = 0;
            $u->pin_terkunci_sampai = now()->addMinutes(self::MENIT_KUNCI);
        }
        $u->save();

        LogAktivitas::catat($terkunci ? 'pin_terkunci' : 'pin_salah', $terkunci ? 'Dikunci '.self::MENIT_KUNCI.' menit' : null);

        if ($terkunci) {
            return redirect('/pin/masuk');
        }

        $sisa = self::BATAS_SALAH - $u->pin_percobaan;

        return back()->withErrors(['pin' => "PIN salah. Sisa percobaan: {$sisa}."]);
    }

    private function tujuanSetelahPin(User $u): string
    {
        if ($u->role === 'penerima') {
            return match ($u->status_penerima) {
                'menunggu' => '/tunggu-verifikasi',
                'ditolak' => '/status-penerima',
                default => '/',
            };
        }

        return '/';
    }
}