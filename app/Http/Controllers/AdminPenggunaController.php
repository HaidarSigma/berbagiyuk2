<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Barang;
use App\Models\BarangMedia;
use App\Models\LaporanMasalah;
use App\Models\Pengambilan;
use App\Models\Permintaan;
use App\Models\ResetKode;
use App\Models\Tugas;
use App\Models\User;
use App\Rules\PasswordKuat;
use App\Support\Gambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AdminPenggunaController extends Controller
{
    private function bisaDiatur(User $u): void
    {
        abort_if($u->role === 'admin' || $u->id === auth()->id(), 403);
    }

    public function index(Request $r)
    {
        $pengguna = User::query()
            ->when($r->role, fn ($q, $v) => $q->where('role', $v))
            ->when($r->q, fn ($q, $k) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$k}%")
                ->orWhere('email', 'like', "%{$k}%")))
            ->latest()->paginate(20)->withQueryString();

        $aktivitasSesi = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->whereIn('user_id', $pengguna->getCollection()->pluck('id'))
                ->select('user_id', DB::raw('MAX(last_activity) as terakhir_aktif'))
                ->groupBy('user_id')
                ->pluck('terakhir_aktif', 'user_id')
            : collect();

        $pengguna->getCollection()->each(function (User $user) use ($aktivitasSesi) {
            $timestamp = $aktivitasSesi->get($user->id);
            $user->setAttribute('sedang_online', $timestamp !== null && (int) $timestamp >= now()->subMinutes(5)->timestamp);
            $user->setAttribute('terakhir_online', $timestamp ? \Illuminate\Support\Carbon::createFromTimestamp((int) $timestamp) : null);
        });

        return view('admin.pengguna', ['pengguna' => $pengguna]);
    }

    public function nonaktifkan(Request $r, User $user)
    {
        $this->bisaDiatur($user);
        $data = $r->validate(['alasan_nonaktif' => 'required|string|max:200']);

        $user->forceFill(['aktif' => false, 'alasan_nonaktif' => $data['alasan_nonaktif']])->save();
        LogAktivitas::catat('akun_dinonaktifkan', $user->email.' | '.$data['alasan_nonaktif']);

        return back()->with('status', "Akun {$user->name} dinonaktifkan.");
    }

    public function aktifkan(User $user)
    {
        $this->bisaDiatur($user);

        $user->forceFill(['aktif' => true, 'alasan_nonaktif' => null])->save();
        LogAktivitas::catat('akun_diaktifkan', $user->email);

        return back()->with('status', "Akun {$user->name} diaktifkan kembali.");
    }

    public function hapus(User $user)
    {
        $this->bisaDiatur($user);

        if ($alasan = $user->penghalangHapusAkun()) {
            return back()->withErrors(['hapus' => $alasan]);
        }

        if ($user->role === 'petugas') {
            $adaTugasAktif = Pengambilan::where('petugas_id', $user->id)
                ->where('status', 'ditugaskan')->exists()
                || Tugas::where('petugas_id', $user->id)
                    ->whereIn('status', ['baru', 'ditugaskan'])->exists()
                || LaporanMasalah::where('ditugaskan_ke', $user->id)
                    ->whereIn('status', ['baru', 'ditangani'])->exists();

            if ($adaTugasAktif) {
                return back()->withErrors([
                    'hapus' => 'Akun petugas masih memiliki tugas atau laporan aktif. Selesaikan atau alihkan tugas tersebut sebelum menghapus akun.',
                ]);
            }
        }

        $barangIds = Barang::where('user_id', $user->id)->pluck('id');
        $media = BarangMedia::whereIn('barang_id', $barangIds)->get(['jenis', 'path']);
        $permintaanIds = Permintaan::where('penerima_id', $user->id)
            ->orWhereIn('barang_id', $barangIds)
            ->pluck('id');
        $laporan = LaporanMasalah::where('pelapor_id', $user->id)
            ->orWhereIn('permintaan_id', $permintaanIds)
            ->get(['foto_path', 'video_path', 'foto_tindak_lanjut_path']);

        $berkasPublik = Barang::whereIn('id', $barangIds)->pluck('foto')
            ->merge($media->where('jenis', 'foto')->pluck('path'))
            ->filter()->unique()->values()->all();
        if ($user->foto_profil) {
            $berkasPublik[] = $user->foto_profil;
        }

        $berkasLokal = $media->where('jenis', 'video')->pluck('path')
            ->merge([$user->dokumen, $user->foto_verifikasi, $user->foto_ktp_verifikasi])
            ->merge($laporan->pluck('foto_path'))
            ->merge($laporan->pluck('video_path'))
            ->merge($laporan->pluck('foto_tindak_lanjut_path'))
            ->filter()->unique()->values()->all();

        $id = $user->id;
        $email = $user->email;
        $nama = $user->name;
        $peran = $user->role;

        DB::transaction(function () use ($user, $email) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            ResetKode::where('email', $email)->delete();
            $user->delete();
        });

        Storage::disk('public')->delete($berkasPublik);
        Storage::disk('local')->delete($berkasLokal);
        LogAktivitas::catat('akun_dihapus_admin', "ID {$id} | {$peran} | {$email}");

        return back()->with('status', "Akun {$nama} berhasil dihapus permanen.");
    }

    public function buatPetugas(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users',
            'no_hp'    => 'required|string|max:20',
            'password' => ['required', new PasswordKuat],
            'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $fotoProfil = $r->hasFile('foto_profil')
            ? Gambar::simpan($r->file('foto_profil'), 'profil', 'public', 600)
            : null;

        User::forceCreate([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'no_hp'             => $data['no_hp'],
            'password'          => bcrypt($data['password']),
            'foto_profil'       => $fotoProfil,
            'role'              => 'petugas',
            'terverifikasi'     => true,
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            'wajib_ganti_password' => true,
        ]);
        LogAktivitas::catat('petugas_dibuat', $data['email']);

        return back()->with('status', 'Akun petugas dibuat. Saat login pertama, petugas perlu membuat PIN, menyiapkan TOTP, lalu mengganti password awal.');
    }
}
