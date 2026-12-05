<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalah;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Models\User;
use App\Notifications\StatusDonasiBerubah;
use App\Support\NotifikasiAdmin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LaporanMasalahController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(isset(LaporanMasalah::KATEGORI_PERAN[$user->role]), 403);

        $data = $request->validate([
            'permintaan_id' => ['required', 'integer', 'exists:permintaans,id'],
            'kategori' => ['required', Rule::in(array_keys(LaporanMasalah::kategoriUntuk($user->role)))],
            'pesan' => ['required', 'string', 'min:10', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:20480'],
        ]);

        $permintaan = Permintaan::with('barang', 'tugas')->findOrFail($data['permintaan_id']);
        $boleh = match ($user->role) {
            'penerima' => (int) $permintaan->penerima_id === (int) $user->id,
            'donatur' => (int) $permintaan->barang->user_id === (int) $user->id,
            'petugas' => (int) ($permintaan->tugas?->petugas_id) === (int) $user->id,
            default => false,
        };
        abort_unless($boleh, 403);

        // Laporan donor/penerima otomatis masuk ke petugas pengiriman yang sudah menangani tugas ini.
        // Laporan yang dibuat petugas sendiri tetap masuk ke admin untuk ditinjau.
        $petugasTujuan = $user->role === 'petugas' ? null : $permintaan->tugas?->petugas_id;

        $sudahAktif = LaporanMasalah::where('permintaan_id', $permintaan->id)
            ->where('pelapor_id', $user->id)
            ->whereIn('status', ['baru', 'ditangani'])
            ->exists();
        if ($sudahAktif) {
            return back()->withInput($request->only('permintaan_id', 'kategori', 'pesan'))
                ->withErrors(['laporan' => 'Laporanmu untuk permintaan ini masih ditinjau. Tunggu tanggapan sebelum mengirim laporan baru.']);
        }

        $fotoPath = null;
        $videoPath = null;
        try {
            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('laporan-masalah', 'local');
            }
            if ($request->hasFile('video')) {
                $videoPath = $request->file('video')->store('laporan-masalah', 'local');
            }

            $laporan = LaporanMasalah::create([
                'permintaan_id' => $data['permintaan_id'],
                'pelapor_id' => $user->id,
                'ditugaskan_ke' => $petugasTujuan,
                'kategori' => $data['kategori'],
                'pesan' => $data['pesan'],
                'foto_path' => $fotoPath,
                'video_path' => $videoPath,
                'status' => 'baru',
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_filter([$fotoPath, $videoPath]));
            throw $e;
        }

        NotifikasiAdmin::kirim(
            'Laporan masalah baru',
            'Tiket '.$laporan->kode_tiket.' · '.$user->name.' melaporkan masalah pada barang "'.$permintaan->barang->judul.'".',
            '/admin/laporan'
        );
        if ($petugasTujuan) {
            User::find($petugasTujuan)?->notify(new StatusDonasiBerubah(
                'Laporan baru tentang pengirimanmu',
                'Tiket '.$laporan->kode_tiket.' · Ada laporan terkait barang "'.$permintaan->barang->judul.'" yang perlu kamu tindak lanjuti.',
                '/petugas/laporan'
            ));
        }
        LogAktivitas::catat('laporan_masalah_dibuat', 'Tiket '.$laporan->kode_tiket.' untuk permintaan #'.$permintaan->id);

        return back()->with('status', 'Laporan '.$laporan->kode_tiket.' berhasil dikirim. Tanggapan akan muncul di sini.')
            ->with('bersihkan_draf_laporan', $permintaan->id);
    }

    public function media(Request $request, LaporanMasalah $laporan, string $jenis)
    {
        abort_unless(in_array($jenis, ['foto', 'video', 'bukti-petugas'], true), 404);
        $user = $request->user();
        abort_unless(
            $user->role === 'admin'
            || (int) $laporan->pelapor_id === (int) $user->id
            || (int) $laporan->ditugaskan_ke === (int) $user->id,
            403
        );

        $path = match ($jenis) {
            'foto' => $laporan->foto_path,
            'video' => $laporan->video_path,
            'bukti-petugas' => $laporan->foto_tindak_lanjut_path,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => Storage::disk('local')->mimeType($path),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
