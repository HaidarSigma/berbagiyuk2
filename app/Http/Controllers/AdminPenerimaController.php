<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPenerimaController extends Controller
{
    public function index()
    {
        $penerima = User::where('role', 'penerima')
            ->where('status_penerima', 'menunggu')
            ->whereNotNull('email_verified_at')
            ->latest()
            ->get();

        $aktivitasSesi = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->whereIn('user_id', $penerima->pluck('id'))
                ->select('user_id', DB::raw('MAX(last_activity) as terakhir_aktif'))
                ->groupBy('user_id')
                ->pluck('terakhir_aktif', 'user_id')
            : collect();

        $penerima->each(function (User $user) use ($aktivitasSesi) {
            $timestamp = $aktivitasSesi->get($user->id);
            $user->setAttribute('sedang_online', $timestamp !== null && (int) $timestamp >= now()->subMinutes(5)->timestamp);
            $user->setAttribute('terakhir_online', $timestamp ? \Illuminate\Support\Carbon::createFromTimestamp((int) $timestamp) : null);
        });

        return view('admin.penerima', [
            'penerima' => $penerima,
        ]);
    }

    public function dokumen(User $user)
{
    abort_unless($user->role === 'penerima' && $user->hasVerifiedEmail() && $user->dokumen, 404);

    try {
        $isi = \Illuminate\Support\Facades\Crypt::decrypt(Storage::get($user->dokumen));
    } catch (\Throwable $e) {
        abort(404, 'Dokumen tidak dapat dibaca.');
    }

    $ext  = pathinfo(substr($user->dokumen, 0, -4), PATHINFO_EXTENSION);
    $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';

    \App\Models\LogAktivitas::catat('dokumen_dibuka', 'Penerima: '.$user->name);

    return response($isi, 200, ['Content-Type' => $mime, 'Content-Disposition' => 'inline']);
}
    public function setujui(User $user)
    {
        abort_unless(
            $user->role === 'penerima'
                && $user->status_penerima === 'menunggu'
                && $user->hasVerifiedEmail()
                && $user->foto_verifikasi
                && $user->foto_ktp_verifikasi,
            404
        );

        $fotoVerifikasi = $user->foto_verifikasi;
        $fotoKtpVerifikasi = $user->foto_ktp_verifikasi;
        $user->forceFill([
            'status_penerima' => 'disetujui',
            'alasan_tolak_penerima' => null,
            'foto_verifikasi' => null,
            'foto_ktp_verifikasi' => null,
        ])->save();
        $this->hapusFotoVerifikasi($fotoVerifikasi);
        $this->hapusFotoVerifikasi($fotoKtpVerifikasi);

        return back()->with('status', "Penerima '{$user->name}' disetujui.");
    }

    public function tolak(Request $r, User $user)
    {
        abort_unless(
            $user->role === 'penerima'
                && $user->status_penerima === 'menunggu'
                && $user->hasVerifiedEmail()
                && $user->foto_verifikasi
                && $user->foto_ktp_verifikasi,
            404
        );

        $data = $r->validate(['alasan_tolak_penerima' => 'required|string|max:500']);
        $fotoVerifikasi = $user->foto_verifikasi;
        $fotoKtpVerifikasi = $user->foto_ktp_verifikasi;
        $user->forceFill([
            'status_penerima' => 'ditolak',
            'alasan_tolak_penerima' => $data['alasan_tolak_penerima'],
            'foto_verifikasi' => null,
            'foto_ktp_verifikasi' => null,
        ])->save();
        $this->hapusFotoVerifikasi($fotoVerifikasi);
        $this->hapusFotoVerifikasi($fotoKtpVerifikasi);

        return back()->with('status', "Penerima '{$user->name}' ditolak.");
    }

    private function hapusFotoVerifikasi(?string $path): void
    {
        $disk = Storage::disk('local');
        if ($path && $disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('Foto verifikasi penerima gagal dihapus setelah keputusan admin.');
        }
    }
}
