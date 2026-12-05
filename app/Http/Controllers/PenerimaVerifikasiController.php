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

        if ($user->status_penerima === 'menunggu' && $user->foto_verifikasi) {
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
            'foto_verifikasi' => 'required|image|mimes:jpg,jpeg,png|max:3072',
        ], [
            'foto_verifikasi.required' => 'Ambil foto wajah bersama kartu menggunakan kamera.',
            'foto_verifikasi.image' => 'Foto tidak terbaca sebagai gambar. Silakan ambil ulang.',
            'foto_verifikasi.mimes' => 'Foto harus berformat JPG atau PNG.',
            'foto_verifikasi.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $file = $request->file('foto_verifikasi');
        $mime = $file->getMimeType();
        $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        if (! $ekstensi) {
            return back()->withErrors(['foto_verifikasi' => 'Foto harus berformat JPG atau PNG.']);
        }

        $path = 'foto-verifikasi-penerima/'.Str::uuid().'.'.$ekstensi.'.enc';
        $isi = Crypt::encrypt(file_get_contents($file->getRealPath()));
        if (! Storage::disk('local')->put($path, $isi)) {
            throw new \RuntimeException('Foto verifikasi penerima gagal disimpan.');
        }

        $fotoLama = $user->foto_verifikasi;
        $user->forceFill(['foto_verifikasi' => $path])->save();
        if ($fotoLama) {
            Storage::disk('local')->delete($fotoLama);
        }

        LogAktivitas::catat('foto_verifikasi_penerima_disimpan');
        if ($user->status_penerima === 'menunggu' && $user->hasVerifiedEmail()) {
            NotifikasiAdmin::kirim(
                'Penerima baru menunggu verifikasi',
                $user->name.' mengirim foto verifikasi dan menunggu pemeriksaan.',
                '/admin/penerima'
            );
        }

        if ($user->status_penerima === 'menunggu') {
            $redirect = $user->hasVerifiedEmail()
                ? redirect('/tunggu-verifikasi')
                : redirect()->route('verification.notice');

            return $redirect->with('status', 'Foto verifikasi berhasil dikirim. Silakan lanjutkan verifikasi email.');
        }

        return redirect('/status-penerima')
            ->with('status', 'Foto verifikasi berhasil diperbarui. Kamu bisa mengirim ulang pengajuan.');
    }

    public function fotoUntukAdmin(User $user)
    {
        abort_unless(
            $user->role === 'penerima'
                && $user->status_penerima === 'menunggu'
                && $user->hasVerifiedEmail()
                && $user->foto_verifikasi,
            404
        );

        try {
            $isi = Crypt::decrypt(Storage::disk('local')->get($user->foto_verifikasi));
        } catch (DecryptException|FileNotFoundException|\League\Flysystem\UnableToReadFile $e) {
            abort(404, 'Foto verifikasi tidak dapat dibaca.');
        }

        LogAktivitas::catat('foto_verifikasi_penerima_dibuka', 'Penerima: '.$user->name);

        $ekstensi = pathinfo(substr($user->foto_verifikasi, 0, -4), PATHINFO_EXTENSION);
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ekstensi] ?? 'application/octet-stream';

        return response($isi, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
