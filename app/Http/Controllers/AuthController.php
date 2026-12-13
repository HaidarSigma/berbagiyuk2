<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\DemoNik;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\TanggalLahirNIK;
use App\Support\Wilayah;

class AuthController extends Controller
{
    public function formDaftar() { return view('auth.daftar'); }
    public function formMasuk()  { return view('auth.masuk'); }

    public function daftar(Request $r)
    {
        $data = $r->validate([
            'nik'            => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'name'           => 'required|string|max:100',
            'tanggal_lahir'  => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'email'          => 'required|email|unique:users',
            'password'       => ['required', 'confirmed', new \App\Rules\PasswordKuat],
            'role'           => 'required|in:donatur,penerima',
            'no_hp'          => 'required|string|max:20',
            'alamat'         => 'required|string',
            'kecamatan'      => ['required', Rule::in(config('wilayah.kecamatan', []))],
            'desa_kelurahan' => ['required', Rule::in(config('wilayah.desa_kelurahan')[$r->input('kecamatan')] ?? [])],
            ...Wilayah::aturan(),
            'jenis_penerima' => 'required_if:role,penerima|nullable|in:keluarga_kurang_mampu,panti_yayasan,korban_bencana,pelajar',
            'lembaga_panti' => [
                Rule::requiredIf(fn () => $r->input('role') === 'penerima' && $r->input('jenis_penerima') === 'panti_yayasan'),
                'nullable',
                Rule::in([...array_keys(config('wilayah.panti', [])), 'lainnya']),
            ],
            'nama_lembaga_lain' => [
                Rule::requiredIf(fn () => $r->input('role') === 'penerima' && $r->input('lembaga_panti') === 'lainnya'),
                'nullable',
                'string',
                'max:150',
            ],
            'dokumen'        => 'required_if:role,penerima|nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'email.unique' => 'Email ini sudah digunakan. Coba masuk dengan akun tersebut; jika belum diverifikasi, kamu bisa mengirim ulang tautannya.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'desa_kelurahan.required' => 'Pilih desa atau kelurahan.',
            'desa_kelurahan.in' => 'Desa/kelurahan harus sesuai dengan kecamatan yang dipilih.',
            'lembaga_panti.required' => 'Pilih nama panti asuhan/yayasan.',
            'lembaga_panti.in' => 'Pilihan panti asuhan/yayasan tidak valid.',
            'nama_lembaga_lain.required' => 'Isi nama resmi panti asuhan/yayasan.',
        ]);

        $nikTerverifikasi = $r->session()->get('nik_demo_terverifikasi');
        if (! is_string($nikTerverifikasi)
            || ! hash_equals($nikTerverifikasi, $data['nik'])
            || ! DemoNik::where('nik', $data['nik'])->exists()) {
            throw ValidationException::withMessages([
                'nik' => 'Verifikasi NIK wajib dilakukan dan NIK harus terdaftar.',
            ]);
        }
        if (! TanggalLahirNIK::cocokDengan($data['nik'], $data['tanggal_lahir'])) {
            throw ValidationException::withMessages([
                'tanggal_lahir' => 'Tanggal lahir harus sesuai dengan tanggal pada NIK. Periksa kembali NIK yang dimasukkan.',
            ]);
        }
        $data['alamat'] = trim($data['alamat']).', Desa/Kelurahan '.$data['desa_kelurahan'].', Kecamatan '.$data['kecamatan'].', Kabupaten Boyolali, Jawa Tengah';
        $data['password'] = bcrypt($data['password']);
        $data['password_changed_at'] = now();

        if ($data['role'] === 'penerima') {
            if ($data['jenis_penerima'] === 'panti_yayasan') {
                $data['nama_lembaga'] = $data['lembaga_panti'] === 'lainnya'
                    ? trim($data['nama_lembaga_lain'])
                    : config('wilayah.panti')[$data['lembaga_panti']];
            }
            unset($data['lembaga_panti'], $data['nama_lembaga_lain']);

            $nama = 'dokumen/'.\Illuminate\Support\Str::uuid().'.'.$r->file('dokumen')->extension().'.enc';
            \Illuminate\Support\Facades\Storage::put($nama, \Illuminate\Support\Facades\Crypt::encrypt(file_get_contents($r->file('dokumen')->getRealPath())));
            $data['dokumen'] = $nama;
            $data['status_penerima'] = 'menunggu';
        } else {
            unset($data['jenis_penerima'], $data['lembaga_panti'], $data['nama_lembaga_lain'], $data['dokumen']);
        }

        $user = User::create($data);
        $r->session()->forget('nik_demo_terverifikasi');
        Auth::login($user);
        $r->session()->put('sesi_versi', (int) $user->sesi_versi);
        $emailTerkirim = $this->kirimEmailVerifikasi($user, true);

        $response = redirect($user->role === 'penerima'
            ? route('penerima.verifikasi-foto')
            : route('verification.notice'));
        return $emailTerkirim
            ? $response
            : $response->with('email_error', 'Akunmu sudah dibuat, tetapi email verifikasi belum berhasil dikirim. Periksa koneksi email lalu coba kirim ulang.');
    }

    public function masuk(Request $r)
    {
        $ingatSaya = $r->boolean('ingat_saya');

        if (Auth::attempt($r->only('email', 'password'), $ingatSaya)) {
            if (! Auth::user()->aktif) {
                \App\Models\LogAktivitas::catat('login_ditolak_nonaktif', 'Email: '.$r->email);
                Auth::logout();
                $r->session()->invalidate();
                $r->session()->regenerateToken();
                return back()->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi admin.'])->onlyInput('email');
            }

            $r->session()->regenerate();
            $r->session()->forget('pin_ok');
            $r->session()->put('sesi_versi', (int) Auth::user()->sesi_versi);
            \App\Models\LogAktivitas::catat('login');

            $user = Auth::user();
            if (! $user->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }

            return redirect($user->pin ? '/pin/masuk' : '/pin/buat');
        }

        \App\Models\LogAktivitas::catat('login_gagal', 'Email: '.$r->email);
        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function kirimUlangVerifikasi(Request $r)
    {
        $terkirim = $this->kirimEmailVerifikasi($r->user());

        return $terkirim
            ? back()->with('status', 'Email verifikasi dikirim ulang.')
            : back()->with('email_error', 'Email belum berhasil dikirim. Periksa koneksi email lalu coba lagi.');
    }

    private function kirimEmailVerifikasi(User $user, bool $baruTerdaftar = false): bool
    {
        try {
            $apiKeyResend = config('services.resend.key');

            if ($apiKeyResend) {
                $pengirim = config('mail.from.address');
                $namaPengirim = config('mail.from.name', 'BerbagiYuk');

                if (! $pengirim || ! $namaPengirim) {
                    throw new \RuntimeException('Alamat pengirim email belum dikonfigurasi.');
                }

                $urlVerifikasi = URL::temporarySignedRoute(
                    'verification.verify',
                    now()->addMinutes((int) config('auth.verification.expire', 60)),
                    [
                        'id' => $user->getKey(),
                        'hash' => sha1($user->getEmailForVerification()),
                    ]
                );

                $namaAman = e($user->name);
                $urlAman = e($urlVerifikasi);
                $response = Http::withToken($apiKeyResend)
                    ->acceptJson()
                    ->post('https://api.resend.com/emails', [
                        'from' => "{$namaPengirim} <{$pengirim}>",
                        'to' => [$user->getEmailForVerification()],
                        'subject' => 'Verifikasi email BerbagiYuk',
                        'text' => "Halo {$user->name},\n\nKlik tautan berikut untuk memverifikasi email akun BerbagiYuk kamu:\n{$urlVerifikasi}\n\nTautan ini berlaku selama ".config('auth.verification.expire', 60).' menit. Jika kamu tidak membuat akun, abaikan email ini.',
                        'html' => "<p>Halo {$namaAman},</p><p>Terima kasih sudah mendaftar di BerbagiYuk. Klik tombol berikut untuk memverifikasi alamat emailmu:</p><p><a href=\"{$urlAman}\">Verifikasi Email</a></p><p>Tautan ini berlaku selama ".(int) config('auth.verification.expire', 60).' menit. Jika kamu tidak membuat akun, abaikan email ini.</p>',
                    ]);

                if (! $response->successful()) {
                    Log::warning('Resend menolak email verifikasi.', [
                        'user_id' => $user->id,
                        'status' => $response->status(),
                        'response' => $response->json(),
                    ]);

                    return false;
                }

                return true;
            }

            if ($baruTerdaftar) {
                event(new Registered($user));
            } else {
                $user->sendEmailVerificationNotification();
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function keluar(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/');
    }
}
