<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\NotifikasiAdmin;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PenerimaVerifikasiController extends Controller
{
    public function form(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'penerima'
                && in_array($user->status_penerima, ['menunggu', 'ditolak'], true),
            403
        );

        if ($user->status_penerima === 'menunggu' && $user->foto_verifikasi && $user->foto_ktp_verifikasi) {
            return redirect($user->hasVerifiedEmail() ? '/tunggu-verifikasi' : route('verification.notice'))
                ->with('status', 'Foto verifikasi sudah terkirim. Silakan lanjutkan verifikasi email.');
        }

        return view('auth.verifikasi-penerima');
    }

    public function simpan(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'penerima'
                && in_array($user->status_penerima, ['menunggu', 'ditolak'], true),
            403
        );

        $request->validate([
            'foto_ktp_verifikasi' => 'required|image|mimes:jpg,jpeg,png|max:3072',
            'foto_verifikasi' => 'required|image|mimes:jpg,jpeg,png|max:3072',
        ], [
            'foto_ktp_verifikasi.required' => 'Ambil foto KTP dengan tulisan yang jelas.',
            'foto_ktp_verifikasi.image' => 'Foto KTP tidak terbaca sebagai gambar.',
            'foto_ktp_verifikasi.mimes' => 'Foto KTP harus berformat JPG atau PNG.',
            'foto_ktp_verifikasi.max' => 'Ukuran foto KTP maksimal 3 MB.',
            'foto_verifikasi.required' => 'Ambil foto wajah sambil memegang KTP.',
            'foto_verifikasi.image' => 'Foto wajah bersama KTP tidak terbaca sebagai gambar.',
            'foto_verifikasi.mimes' => 'Foto wajah bersama KTP harus berformat JPG atau PNG.',
            'foto_verifikasi.max' => 'Ukuran foto wajah bersama KTP maksimal 3 MB.',
        ]);

        $pathKtp = $this->simpanFotoEnkripsi($request->file('foto_ktp_verifikasi'), 'ktp');
        try {
            $pathWajah = $this->simpanFotoEnkripsi($request->file('foto_verifikasi'), 'wajah');
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($pathKtp);
            throw $e;
        }

        $fotoKtpLama = $user->foto_ktp_verifikasi;
        $fotoWajahLama = $user->foto_verifikasi;
        try {
            $user->forceFill([
                'foto_ktp_verifikasi' => $pathKtp,
                'foto_verifikasi' => $pathWajah,
            ])->save();
        } catch (\Throwable $e) {
            Storage::disk('local')->delete([$pathKtp, $pathWajah]);
            throw $e;
        }
        Storage::disk('local')->delete(array_filter([$fotoKtpLama, $fotoWajahLama]));

        LogAktivitas::catat('foto_verifikasi_penerima_disimpan');
        if ($user->status_penerima === 'menunggu' && $user->hasVerifiedEmail()) {
            NotifikasiAdmin::kirim(
                'Penerima baru menunggu verifikasi',
                $user->name.' mengirim foto KTP dan foto wajah bersama KTP untuk diperiksa.',
                '/admin/penerima'
            );
        }

        if ($user->status_penerima === 'menunggu') {
            $redirect = $user->hasVerifiedEmail()
                ? redirect('/tunggu-verifikasi')
                : redirect()->route('verification.notice');

            return $redirect->with('status', 'Kedua foto verifikasi berhasil dikirim. Silakan lanjutkan verifikasi email.');
        }

        return redirect('/status-penerima')
            ->with('status', 'Kedua foto verifikasi berhasil diperbarui. Kamu bisa mengirim ulang pengajuan.');
    }

    private function simpanFotoEnkripsi(\Illuminate\Http\UploadedFile $file, string $jenis): string
    {
        $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$file->getMimeType()] ?? null;
        if (! $ekstensi) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                ($jenis === 'ktp' ? 'foto_ktp_verifikasi' : 'foto_verifikasi') => 'Foto harus berformat JPG atau PNG.',
            ]);
        }

        $path = 'foto-verifikasi-penerima/'.$jenis.'/'.Str::uuid().'.'.$ekstensi.'.enc';
        $isi = Crypt::encrypt(file_get_contents($file->getRealPath()));
        if (! Storage::disk('local')->put($path, $isi)) {
            throw new \RuntimeException('Foto verifikasi penerima gagal disimpan.');
        }

        return $path;
    }

    public function fotoUntukAdmin(User $user, string $jenis = 'wajah')
    {
        abort_unless(in_array($jenis, ['ktp', 'wajah'], true), 404);
        $path = $jenis === 'ktp' ? $user->foto_ktp_verifikasi : $user->foto_verifikasi;
        abort_unless(
            $user->role === 'penerima'
                && $user->status_penerima === 'menunggu'
                && $user->hasVerifiedEmail()
                && $path,
            404
        );

        try {
            $isi = Crypt::decrypt(Storage::disk('local')->get($path));
        } catch (DecryptException|FileNotFoundException|\League\Flysystem\UnableToReadFile $e) {
            abort(404, 'Foto verifikasi tidak dapat dibaca.');
        }

        LogAktivitas::catat('foto_verifikasi_penerima_dibuka', 'Foto '.$jenis.' | Penerima: '.$user->name);

        $ekstensi = pathinfo(substr($path, 0, -4), PATHINFO_EXTENSION);
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ekstensi] ?? 'application/octet-stream';

        return response($isi, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
