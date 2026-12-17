<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Rules\PasswordKuat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Models\Barang;
use App\Models\ResetKode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\Wilayah;
use App\Support\Gambar;
use Illuminate\Validation\Rule;
use App\Support\Perangkat;
use Carbon\Carbon;

class PengaturanController extends Controller
{
    private const ALASAN = [
    'umum'      => 'Memakai perangkat umum atau pinjaman',
    'hilang'    => 'Perangkat hilang atau dicuri',
    'dicurigai' => 'Curiga akun dipakai orang lain',
    'ganti'     => 'Berganti perangkat',
    'lainnya'   => 'Alasan lain',
];

private function sesiAktif(Request $r): array
{
    $batas = now()->subMinutes((int) config('session.lifetime'))->timestamp;

    return DB::table('sessions')
        ->where('user_id', $r->user()->id)
        ->where('last_activity', '>=', $batas)
        ->orderByDesc('last_activity')
        ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
        ->map(fn ($s) => [
            'ref'       => hash_hmac('sha256', $s->id, config('app.key')),   // ID sesi asli tidak pernah dikirim ke browser
            'ini'       => $s->id === $r->session()->getId(),
            'perangkat' => Perangkat::label($s->user_agent),
            'seluler'   => Perangkat::seluler($s->user_agent),
            'ip'        => $s->ip_address,
            'terakhir'  => Carbon::createFromTimestamp($s->last_activity),
        ])->all();
}
// Mengembalikan pesan kesalahan, atau null bila PIN benar. Ikut menghitung batas salah PIN dan penguncian.
private function periksaPin(Request $r): ?string
{
    $u = $r->user();

    if ($u->pin_terkunci_sampai && now()->lt($u->pin_terkunci_sampai)) {
        LogAktivitas::catat('pin_terkunci', 'Percobaan saat terkunci (keamanan sesi)');
        return 'PIN sedang terkunci karena terlalu banyak salah. Coba lagi nanti.';
    }

    if (Hash::check((string) $r->pin, (string) $u->pin)) {
        $u->forceFill(['pin_percobaan' => 0, 'pin_terkunci_sampai' => null])->save();
        return null;
    }

    $u->pin_percobaan++;
    $terkunci = $u->pin_percobaan >= PinController::BATAS_SALAH;
    if ($terkunci) {
        $u->pin_percobaan = 0;
        $u->pin_terkunci_sampai = now()->addMinutes(PinController::MENIT_KUNCI);
    }
    $u->save();

    LogAktivitas::catat($terkunci ? 'pin_terkunci' : 'pin_salah', 'Keamanan sesi');

    return $terkunci
        ? 'PIN salah terlalu sering. PIN dikunci '.PinController::MENIT_KUNCI.' menit.'
        : 'PIN salah. Sisa percobaan: '.(PinController::BATAS_SALAH - $u->pin_percobaan).'.';
}
    public function index(Request $r)
    {
        $u = auth()->user();
        $alamatJalan = $u->alamat;
        $kecamatan = $u->kecamatan;
        $desaKelurahan = $u->desa_kelurahan;
        $sesiAktif  = $this->sesiAktif($r);
        $alasanSesi = self::ALASAN;

        if (in_array($u->role, ['donatur', 'penerima'])) {
            if (! $kecamatan && preg_match('/, Kecamatan ([^,]+), Kabupaten Boyolali, Jawa Tengah$/u', (string) $alamatJalan, $cocok)) {
                $kecamatan = trim($cocok[1]);
            }
            if (! $desaKelurahan && preg_match('/, Desa\/Kelurahan ([^,]+), Kecamatan [^,]+, Kabupaten Boyolali, Jawa Tengah$/u', (string) $alamatJalan, $cocok)) {
                $desaKelurahan = trim($cocok[1]);
            }
            $alamatJalan = preg_replace('/, (?:Desa\/Kelurahan [^,]+, )?Kecamatan [^,]+, Kabupaten Boyolali, Jawa Tengah$/u', '', (string) $alamatJalan);
        }

        return view('pengaturan', compact('u', 'kecamatan', 'desaKelurahan', 'alamatJalan', 'sesiAktif', 'alasanSesi'));
    }

    public function profil(Request $r)
    {
        $u      = $r->user();
        $lokasi = in_array($u->role, ['donatur', 'penerima']);
        $wajib  = $lokasi ? 'required' : 'nullable';

        $data = $r->validateWithBag('profil', [
            'name'      => 'required|string|max:100',
            'no_hp'     => 'required|string|max:20',
            'alamat'    => $wajib.'|string',
            'kecamatan' => [$lokasi ? 'required' : 'nullable', Rule::in(config('wilayah.kecamatan', []))],
            'desa_kelurahan' => [
                $lokasi ? 'required' : 'nullable',
                Rule::in($lokasi ? (config('wilayah.desa_kelurahan')[$r->input('kecamatan')] ?? []) : []),
            ],
            ...Wilayah::aturan($lokasi),
        ]);

        if ($lokasi) {
            $jalan = preg_replace('/, (?:Desa\/Kelurahan [^,]+, )?Kecamatan [^,]+, Kabupaten Boyolali, Jawa Tengah$/u', '', trim($data['alamat']));
            $data['alamat'] = trim($jalan, " ,\t\n\r\0\x0B").', Desa/Kelurahan '.$data['desa_kelurahan'].', Kecamatan '.$data['kecamatan'].', Kabupaten Boyolali, Jawa Tengah';
        } else {
            unset($data['alamat'], $data['kecamatan'], $data['desa_kelurahan'], $data['latitude'], $data['longitude']);
        }

        $u->update($data);
        LogAktivitas::catat('profil_diubah');

        return back()->with('status', 'Profil berhasil diperbarui.')->with('bagian', 'profil');
    }

    public function password(Request $r)
    {
        $r->validateWithBag('password', [
            'password_lama' => 'required',
            'password'      => ['required', 'confirmed', 'different:password_lama', new PasswordKuat],
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $u = $r->user();

        if (! Hash::check($r->password_lama, $u->password)) {
            LogAktivitas::catat('password_gagal_diganti');
            return back()->withErrors(['password_lama' => 'Password lama salah.'], 'password');
        }

        $u->forceFill([
            'password' => bcrypt($r->password),
            'password_changed_at' => now(),
            'wajib_ganti_password' => false,
        ])->save();
        $u->putusSesi(true);
        LogAktivitas::catat('password_diganti');

        try {
            Mail::raw('Password akun BerbagiYuk kamu baru saja diubah. Jika bukan kamu yang melakukannya, segera hubungi admin.',
                fn ($m) => $m->to($u->email)->subject('Keamanan akun BerbagiYuk'));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'Password berhasil diganti.')->with('bagian', 'password');
    }

    public function pin(Request $r)
    {
        $r->validateWithBag('pin', [
            'pin_lama' => 'required|digits:6',
            'pin'      => 'required|digits:6|confirmed|different:pin_lama',
        ], [
            'pin.confirmed' => 'Konfirmasi PIN tidak cocok.',
            'pin.different' => 'PIN baru harus berbeda dari PIN lama.',
        ]);

        $u = $r->user();

        if (! Hash::check($r->pin_lama, $u->pin)) {
            LogAktivitas::catat('pin_salah', 'Saat mengganti PIN');
            return back()->withErrors(['pin_lama' => 'PIN lama salah.'], 'pin');
        }

        $u->forceFill(['pin' => Hash::make($r->pin), 'pin_percobaan' => 0, 'pin_terkunci_sampai' => null])->save(); $u->putusSesi(true);
        LogAktivitas::catat('pin_diganti');

        return back()->with('status', 'PIN berhasil diganti.')->with('bagian', 'pin');
    }
    public function foto(Request $r)
{
    if (! $r->boolean('submit_foto')) {
        return back()->withErrors(['foto' => 'Klik tombol Unggah Foto untuk mengunggah.'], 'foto');
    }

    $r->validateWithBag('foto', [
        'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
    ], [
        'foto.required' => 'Pilih foto terlebih dahulu.',
        'foto.image'    => 'Berkas harus berupa gambar.',
        'foto.mimes'    => 'Format foto harus JPG, PNG, atau WEBP.',
        'foto.max'      => 'Ukuran foto maksimal 2 MB.',
    ]);

    $u = $r->user();
    if ($u->foto_profil) {
        Storage::disk('public')->delete($u->foto_profil);
    }

    $u->forceFill(['foto_profil' => Gambar::simpan($r->file('foto'), 'profil', 'public', 600)])->save();
    LogAktivitas::catat('foto_profil_diganti');

    return back()->with('status', 'Foto profil diperbarui.')->with('bagian', 'foto');
}

public function hapusFoto(Request $r)
{
    $u = $r->user();
    if ($u->foto_profil) {
        Storage::disk('public')->delete($u->foto_profil);
    }

    $u->forceFill(['foto_profil' => null])->save();
    LogAktivitas::catat('foto_profil_dihapus');

    return back()->with('status', 'Foto profil dihapus.')->with('bagian', 'foto');
}

public function hapusAkun(Request $r)
{
    $u = $r->user();
    abort_unless(in_array($u->role, ['donatur', 'penerima']), 403);

    $r->validateWithBag('hapus', [
        'password_hapus' => 'required',
        'pin_hapus'      => 'required|digits:6',
        'konfirmasi'     => 'required|in:HAPUS',
    ], [
        'konfirmasi.in'       => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.',
        'password_hapus.required' => 'Password wajib diisi.',
        'pin_hapus.required'  => 'PIN wajib diisi.',
        'pin_hapus.digits'    => 'PIN harus 6 angka.',
    ]);

    if (! Hash::check($r->password_hapus, $u->password) || ! Hash::check($r->pin_hapus, $u->pin)) {
        LogAktivitas::catat('hapus_akun_gagal', 'Password atau PIN salah');
        return back()->withErrors(['password_hapus' => 'Password atau PIN salah.'], 'hapus');
    }

    if ($alasan = $u->penghalangHapusAkun()) {
        return back()->withErrors(['password_hapus' => $alasan], 'hapus');
    }

    // Kumpulkan berkas yang harus ikut dihapus sebelum barisnya hilang
    $media        = \App\Models\BarangMedia::whereIn('barang_id', Barang::where('user_id', $u->id)->pluck('id'))->get();
$berkasPublik = Barang::where('user_id', $u->id)->pluck('foto')
    ->merge($media->where('jenis', 'foto')->pluck('path'))->filter()->unique()->values()->all();
$berkasVideo  = $media->where('jenis', 'video')->pluck('path')->all();
if ($u->foto_profil) {
    $berkasPublik[] = $u->foto_profil;
}
    $dokumen = $u->dokumen;
$fotoVerifikasi = $u->foto_verifikasi;
$fotoKtpVerifikasi = $u->foto_ktp_verifikasi;
    $id      = $u->id;
    $peran   = $u->role;
    $email   = $u->email;

    DB::transaction(function () use ($u, $email) {
        DB::table('sessions')->where('user_id', $u->id)->delete();
        $u->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        ResetKode::where('email', $email)->delete();
        // Barang, permintaan, dan relasi lain ikut terhapus lewat cascade di database.
        $u->delete();
    });

    Storage::disk('public')->delete($berkasPublik);
    Storage::disk('local')->delete($berkasVideo);
    Storage::disk('local')->delete(array_filter([$dokumen, $fotoVerifikasi, $fotoKtpVerifikasi]));

    try {
        Mail::raw('Akun BerbagiYuk kamu telah dihapus atas permintaanmu sendiri. Jika bukan kamu yang melakukannya, segera hubungi admin.',
            fn ($m) => $m->to($email)->subject('Akun BerbagiYuk dihapus'));
    } catch (\Throwable $e) {
        report($e);
    }

    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    LogAktivitas::catat('akun_dihapus', "ID {$id} | {$peran}");

    return redirect('/')->with('status', 'Akunmu telah dihapus.');
}

public function keluarSemua(Request $r)
{
    $r->validateWithBag('sesi', ['pin' => 'required|digits:6'], [
        'pin.required' => 'Masukkan PIN untuk melanjutkan.',
        'pin.digits'   => 'PIN terdiri dari 6 angka.',
    ]);

    if ($salah = $this->periksaPin($r)) {
        return back()->withErrors(['pin' => $salah], 'sesi')->with('bagian', 'sesi');
    }

    return $this->akhiriSesiDanWajibResetKredensial($r, 'sesi_lain_diputus');
}

public function keluarkanSesi(Request $r, string $ref)
{
    $r->validateWithBag('sesi', ['pin' => 'required|digits:6'], [
        'pin.required' => 'Masukkan PIN untuk melanjutkan.',
        'pin.digits'   => 'PIN terdiri dari 6 angka.',
    ]);

    if ($salah = $this->periksaPin($r)) {
        return back()->withErrors(['pin' => $salah], 'sesi')->with('bagian', 'sesi');
    }

    $u = $r->user();
    $target = DB::table('sessions')->where('user_id', $u->id)->get(['id', 'user_agent'])
        ->first(fn ($s) => hash_equals(hash_hmac('sha256', $s->id, config('app.key')), $ref));

    abort_if(! $target || $target->id === $r->session()->getId(), 404);
    return $this->akhiriSesiDanWajibResetKredensial(
        $r,
        'sesi_dikeluarkan',
        Perangkat::label($target->user_agent)
    );
}

private function akhiriSesiDanWajibResetKredensial(Request $r, string $aksi, ?string $detail = null)
{
    $u = $r->user();
    $u->forceFill([
        'pin' => null,
        'wajib_ganti_password' => true,
        'remember_token' => \Illuminate\Support\Str::random(60),
    ])->save();
    $u->putusSesi(true);

    LogAktivitas::catat($aksi, $detail);
    DB::table('sessions')->where('user_id', $u->id)
        ->where('id', '!=', $r->session()->getId())
        ->delete();

    return redirect('/pin/buat')->with(
        'status',
        'Perangkat lain sudah dikeluarkan. Buat PIN baru, lalu ganti password untuk mengamankan akunmu.'
    );
}
}
