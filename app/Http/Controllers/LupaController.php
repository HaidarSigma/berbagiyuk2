<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\ResetKode;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class LupaController extends Controller
{
    public function formEmail(Request $r)
    {
        return view('auth.lupa-email', ['tujuan' => $r->query('tujuan') === 'pin' ? 'pin' : 'password']);
    }

    public function kirimKode(Request $r)
{
    $data = $r->validate(['email' => 'required|email', 'tujuan' => 'required|in:password,pin']);

    $user  = User::where('email', $data['email'])->first();
    $staf = $user && in_array($user->role, ['admin', 'petugas'], true);
    $boleh = $user && (
        in_array($user->role, ['donatur', 'penerima'], true)
        || ($staf && $user->totp_aktif)
    );

   if ($user && ! $boleh) {
    LogAktivitas::catat('reset_staf_ditolak', $user->role.' | '.$data['email'], $user->id);
    $pesan = 'Akun staf perlu mengaktifkan verifikasi 2 langkah sebelum dapat memulihkan password atau PIN.';
    return back()->withErrors(['email' => $pesan])->onlyInput('email');
}

    if ($boleh) {
        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        ResetKode::where('email', $user->email)->where('tujuan', $data['tujuan'])->whereNull('dipakai_at')->delete();
        ResetKode::create([
            'email'          => $user->email,
            'tujuan'         => $data['tujuan'],
            'kode'           => Hash::make($kode),
            'kedaluwarsa_at' => now()->addMinutes(10),
        ]);

        try {
            $subjek = 'Kode reset '.$data['tujuan'].' BerbagiYuk';
            $isi = "Kode untuk mengatur ulang {$data['tujuan']} akun BerbagiYuk kamu: {$kode}\n\nBerlaku 10 menit dan hanya bisa dipakai sekali. Jangan bagikan kode ini kepada siapa pun. Jika bukan kamu yang meminta, abaikan email ini.";
            $apiKeyResend = config('services.resend.key');

            if ($apiKeyResend) {
                $pengirim = config('mail.from.address');
                $namaPengirim = config('mail.from.name', 'BerbagiYuk');

                if (! $pengirim || ! $namaPengirim) {
                    throw new \RuntimeException('Alamat pengirim email belum dikonfigurasi.');
                }

                Http::withToken($apiKeyResend)
                    ->acceptJson()
                    ->post('https://api.resend.com/emails', [
                        'from' => "{$namaPengirim} <{$pengirim}>",
                        'to' => [$user->email],
                        'subject' => $subjek,
                        'text' => $isi,
                    ])
                    ->throw();
            } else {
                Mail::raw($isi, fn ($m) => $m->to($user->email)->subject($subjek));
            }
        } catch (\Throwable $e) {
            report($e);
            ResetKode::where('email', $user->email)->where('tujuan', $data['tujuan'])->whereNull('dipakai_at')->delete();
            LogAktivitas::catat('reset_email_gagal', $data['tujuan'], $user->id);

            return back()->withErrors(['email' => 'Email verifikasi belum berhasil dikirim. Periksa konfigurasi email lalu coba lagi.'])->onlyInput('email');
        }
    }

    LogAktivitas::catat('reset_diminta', $data['tujuan'].' | '.$data['email'], $user?->id);

    $r->session()->put(['reset_email' => $data['email'], 'reset_tujuan' => $data['tujuan']]);
    $r->session()->forget(['reset_ok', 'reset_totp_ok']);

    return redirect('/lupa/kode')->with('status', 'Jika email terdaftar, kode 6 angka sudah dikirim. Berlaku 10 menit.');
}

    public function formKode(Request $r)
    {
        abort_unless($r->session()->has('reset_email'), 404);
        $user = User::where('email', $r->session()->get('reset_email'))->first();

        return view('auth.lupa-kode', ['perluTotp' => in_array($user?->role, ['admin', 'petugas'], true)]);
    }

    public function cekKode(Request $r)
    {
        $email  = $r->session()->get('reset_email');
        $tujuan = $r->session()->get('reset_tujuan');
        abort_unless($email && $tujuan, 404);
        $r->validate(['kode' => 'required|digits:6']);

        $rec = ResetKode::where('email', $email)->where('tujuan', $tujuan)->whereNull('dipakai_at')->latest('id')->first();
        $pesan = 'Kode salah atau sudah kedaluwarsa. Minta kode baru.';

        if (! $rec || now()->gt($rec->kedaluwarsa_at) || $rec->percobaan >= 5) {
            LogAktivitas::catat('reset_gagal', 'Kode tidak valid atau kedaluwarsa | '.$email);
            return back()->withErrors(['kode' => $pesan]);
        }

        if (! Hash::check($r->kode, $rec->kode)) {
            $rec->increment('percobaan');
            LogAktivitas::catat('reset_gagal', 'Kode salah | '.$email);
            return back()->withErrors(['kode' => $pesan]);
        }

        $user = User::where('email', $email)->firstOrFail();
        $staf = in_array($user->role, ['admin', 'petugas'], true);
        if ($staf && ! $user->totp_aktif) {
            abort(403);
        }

        $r->session()->put('reset_ok', $rec->id);
        $r->session()->forget('reset_totp_ok');

        return redirect($staf ? '/lupa/totp' : '/lupa/baru');
    }

    public function formTotp(Request $r)
    {
        $this->stafDalamPemulihan($r);

        $user = User::where('email', $r->session()->get('reset_email'))->firstOrFail();
        $sisa = $user->totp_kunci_sampai && now()->lt($user->totp_kunci_sampai)
            ? max(0, $user->totp_kunci_sampai->timestamp - now()->timestamp)
            : 0;

        return response()->view('auth.lupa-totp', ['sisa' => $sisa])->header('Cache-Control', 'no-store');
    }

    public function cekTotp(Request $r)
    {
        $this->stafDalamPemulihan($r);
        $r->validate(['kode' => 'required|string|max:20']);

        $user = User::where('email', $r->session()->get('reset_email'))->firstOrFail();
        if ($user->totp_kunci_sampai && now()->lt($user->totp_kunci_sampai)) {
            LogAktivitas::catat('reset_totp_terkunci', 'Percobaan saat terkunci', $user->id);
            return redirect('/lupa/totp');
        }

        $kode = strtoupper(preg_replace('/\s+/', '', (string) $r->kode));
        $langkah = preg_match('/^\d{6}$/', $kode)
            ? Totp::periksa((string) $user->totp_rahasia, $kode)
            : null;
        $pakaiPulih = false;
        $berhasil = $langkah !== null && $langkah > (int) $user->totp_terakhir;

        if (! $berhasil && ! preg_match('/^\d{6}$/', $kode)) {
            $hash = hash_hmac('sha256', str_replace('-', '', $kode), config('app.key'));
            $daftar = (array) ($user->totp_kode_pulih ?? []);
            foreach ($daftar as $i => $tersimpan) {
                if (hash_equals($tersimpan, $hash)) {
                    unset($daftar[$i]);
                    $user->totp_kode_pulih = array_values($daftar);
                    $berhasil = $pakaiPulih = true;
                    break;
                }
            }
        }

        if ($berhasil) {
            $user->forceFill([
                'totp_terakhir' => $langkah ?? $user->totp_terakhir,
                'totp_gagal' => 0,
                'totp_kunci_sampai' => null,
            ])->save();
            $r->session()->put('reset_totp_ok', true);
            LogAktivitas::catat($pakaiPulih ? 'reset_totp_pulih_dipakai' : 'reset_totp_berhasil', null, $user->id);

            return redirect('/lupa/baru');
        }

        $user->totp_gagal++;
        $terkunci = $user->totp_gagal >= 5;
        if ($terkunci) {
            $user->totp_gagal = 0;
            $user->totp_kunci_sampai = now()->addMinutes(5);
        }
        $user->save();
        LogAktivitas::catat($terkunci ? 'reset_totp_terkunci' : 'reset_totp_salah', null, $user->id);

        return back()->withErrors([
            'kode' => $terkunci
                ? 'Terlalu banyak percobaan. Coba lagi dalam 5 menit.'
                : 'Kode authenticator atau kode pemulihan salah. Sisa percobaan: '.(5 - $user->totp_gagal).'.',
        ]);
    }

    public function formBaru(Request $r)
    {
        $rec = $this->kodeResetAktif($r);
        $user = User::where('email', $r->session()->get('reset_email'))->firstOrFail();
        if (in_array($user->role, ['admin', 'petugas'], true)) {
            abort_unless(in_array($rec->tujuan, ['password', 'pin'], true) && $r->session()->get('reset_totp_ok'), 403);
        }

        return view('auth.lupa-baru', ['tujuan' => $r->session()->get('reset_tujuan')]);
    }

    public function simpan(Request $r)
    {
        $id     = $r->session()->get('reset_ok');
        $email  = $r->session()->get('reset_email');
        $tujuan = $r->session()->get('reset_tujuan');
        abort_unless($id && $email && $tujuan, 403);

        $rec = ResetKode::where('id', $id)->where('email', $email)->whereNull('dipakai_at')->first();
        abort_unless($rec && now()->lte($rec->kedaluwarsa_at), 403);

        $user = User::where('email', $email)->firstOrFail();
        abort_unless(
            in_array($user->role, ['donatur', 'penerima'], true)
            || (in_array($user->role, ['admin', 'petugas'], true)
                && in_array($tujuan, ['password', 'pin'], true)
                && $r->session()->get('reset_totp_ok')),
            403
        );

        if ($tujuan === 'password') {
            $r->validate(
    ['password' => ['required', 'confirmed', new \App\Rules\PasswordKuat]],
    ['password.confirmed' => 'Konfirmasi kata sandi tidak cocok.']
);
            $user->forceFill([
                'password' => bcrypt($r->password),
                'password_changed_at' => now(),
                'wajib_ganti_password' => false,
            ])->save(); $user->putusSesi();
        } else {
            $r->validate(['pin' => 'required|digits:6|confirmed']);
            $user->forceFill(['pin' => Hash::make($r->pin), 'pin_percobaan' => 0, 'pin_terkunci_sampai' => null])->save(); $user->putusSesi();
        }

        $rec->update(['dipakai_at' => now()]);
        if (in_array($user->role, ['admin', 'petugas'], true) && ! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        LogAktivitas::catat('reset_berhasil', $tujuan, $user->id);

        try {
            Mail::raw(
                ucfirst($tujuan)." akun BerbagiYuk kamu baru saja diubah. Jika bukan kamu yang melakukannya, segera hubungi admin.",
                fn ($m) => $m->to($user->email)->subject('Keamanan akun BerbagiYuk')
            );
        } catch (\Throwable $e) {
            report($e);
        }

        $r->session()->forget(['reset_ok', 'reset_email', 'reset_tujuan', 'reset_totp_ok']);

        return redirect('/masuk')->with('status', ucfirst($tujuan).' berhasil diubah. Silakan masuk.');
    }

    private function stafDalamPemulihan(Request $r): void
    {
        $rec = $this->kodeResetAktif($r);
        $user = User::where('email', $r->session()->get('reset_email'))->first();

        abort_unless(
            $user
            && in_array($user->role, ['admin', 'petugas'], true)
            && in_array($rec->tujuan, ['password', 'pin'], true)
            && $user->totp_aktif
            && ! $r->session()->get('reset_totp_ok'),
            403
        );
    }

    private function kodeResetAktif(Request $r): ResetKode
    {
        $id = $r->session()->get('reset_ok');
        $email = $r->session()->get('reset_email');
        $rec = $id && $email
            ? ResetKode::where('id', $id)->where('email', $email)->whereNull('dipakai_at')->first()
            : null;

        abort_unless($rec && now()->lte($rec->kedaluwarsa_at), 403);

        return $rec;
    }
}
