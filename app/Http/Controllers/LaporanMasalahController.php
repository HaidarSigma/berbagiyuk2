<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalah;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Models\Pengambilan;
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
            'permintaan_id' => ['nullable', 'required_without:pengambilan_id', 'integer', 'exists:permintaans,id'],
            'pengambilan_id' => ['nullable', 'required_without:permintaan_id', 'integer', 'exists:pengambilans,id'],
            'kategori' => ['required', 'string'],
            'pesan' => ['required', 'string', 'min:10', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:20480'],
        ]);

        abort_if($request->filled('permintaan_id') && $request->filled('pengambilan_id'), 422);
        $permintaan = $request->filled('permintaan_id') ? Permintaan::with('barang', 'tugas')->findOrFail($data['permintaan_id']) : null;
        $pengambilan = $request->filled('pengambilan_id') ? Pengambilan::with('barang', 'petugas')->findOrFail($data['pengambilan_id']) : null;

        if ($pengambilan) {
            abort_unless($user->role === 'donatur' && (int) $pengambilan->barang?->user_id === (int) $user->id, 403);
            abort_unless(in_array($pengambilan->status, ['baru', 'ditugaskan'], true), 422, 'Laporan penjemputan hanya bisa dikirim sebelum barang dijemput.');
            $kategoriDiizinkan = array_keys(LaporanMasalah::kategoriDonaturSesuaiKonteks('pengambilan'));
            $petugasTujuan = $pengambilan->petugas_id;
            $barang = $pengambilan->barang;
        } else {
            abort_unless($permintaan, 422);
            $boleh = match ($user->role) {
                'penerima' => (int) $permintaan->penerima_id === (int) $user->id,
                'donatur' => (int) $permintaan->barang?->user_id === (int) $user->id,
                'petugas' => (int) ($permintaan->tugas?->petugas_id) === (int) $user->id,
                default => false,
            };
            abort_unless($boleh, 403);
            $kategoriDiizinkan = $user->role === 'donatur' ? array_keys(LaporanMasalah::kategoriDonaturSesuaiKonteks('permintaan')) : array_keys(LaporanMasalah::kategoriUntuk($user->role));
            $petugasTujuan = $user->role === 'petugas' ? null : $permintaan->tugas?->petugas_id;
            $barang = $permintaan->barang;
        }
        abort_unless(in_array($data['kategori'], $kategoriDiizinkan, true), 422, 'Jenis laporan tidak sesuai dengan tahap donasi.');

        $sudahAktif = LaporanMasalah::where('pelapor_id', $user->id)
            ->where(function ($query) use ($permintaan, $pengambilan) {
                $permintaan ? $query->where('permintaan_id', $permintaan->id) : $query->where('pengambilan_id', $pengambilan->id);
            })
            ->whereIn('status', ['baru', 'ditangani'])
            ->exists();
        if ($sudahAktif) {
            return back()->withInput($request->only('permintaan_id', 'pengambilan_id', 'kategori', 'pesan'))
                ->withErrors(['laporan' => 'Laporanmu untuk barang ini masih ditinjau. Tunggu tanggapan sebelum mengirim laporan baru.']);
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
                'permintaan_id' => $permintaan?->id,
                'pengambilan_id' => $pengambilan?->id,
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
            'Tiket '.$laporan->kode_tiket.' · '.$user->name.' melaporkan masalah pada barang "'.$barang->judul.'".',
            '/admin/laporan'
        );
        if ($petugasTujuan) {
            User::find($petugasTujuan)?->notify(new StatusDonasiBerubah(
                'Laporan baru tentang pengirimanmu',
                'Tiket '.$laporan->kode_tiket.' · Ada laporan terkait barang "'.$barang->judul.'" yang perlu kamu tindak lanjuti.',
                '/petugas/laporan'
            ));
        }
        LogAktivitas::catat('laporan_masalah_dibuat', 'Tiket '.$laporan->kode_tiket.' untuk barang "'.$barang->judul.'"');

        return back()->with('status', 'Laporan '.$laporan->kode_tiket.' berhasil dikirim. Tanggapan akan muncul di sini.')
            ->with('bersihkan_draf_laporan', $permintaan?->id ?? ('pengambilan-'.$pengambilan->id));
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
