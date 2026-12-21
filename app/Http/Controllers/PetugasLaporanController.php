<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalah;
use App\Models\LogAktivitas;
use App\Notifications\StatusDonasiBerubah;
use App\Support\NotifikasiAdmin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PetugasLaporanController extends Controller
{
    public function index()
    {
        return view('petugas.laporan', [
            'daftar' => LaporanMasalah::with(['permintaan.barang', 'permintaan.penerima', 'pengambilan.barang', 'pelapor'])
                ->where('ditugaskan_ke', auth()->id())->latest()->paginate(20),
        ]);
    }

    public function ubah(Request $request, LaporanMasalah $laporan)
    {
        abort_unless((int) $laporan->ditugaskan_ke === (int) $request->user()->id, 403);
        abort_if($laporan->status === 'selesai', 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['ditangani', 'selesai'])],
            'tanggapan' => ['required', 'string', 'min:5', 'max:1000'],
            'foto_tindak_lanjut' => ['nullable', 'required_if:status,selesai', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status tindak lanjut tidak valid.',
            'tanggapan.required' => 'Tanggapan wajib diisi.',
            'tanggapan.string' => 'Tanggapan harus berupa teks.',
            'tanggapan.min' => 'Tanggapan minimal :min karakter.',
            'tanggapan.max' => 'Tanggapan maksimal :max karakter.',
            'foto_tindak_lanjut.required_if' => 'Foto tindak lanjut wajib diunggah saat laporan ditandai selesai.',
            'foto_tindak_lanjut.image' => 'Foto tindak lanjut harus berupa gambar.',
            'foto_tindak_lanjut.mimes' => 'Format foto tindak lanjut harus JPG, JPEG, PNG, atau WEBP.',
            'foto_tindak_lanjut.max' => 'Ukuran foto tindak lanjut maksimal 2 MB.',
        ]);

        $unggahanBaru = null;
        $fotoLama = $laporan->foto_tindak_lanjut_path;
        unset($data['foto_tindak_lanjut']);
        try {
            if ($request->hasFile('foto_tindak_lanjut')) {
                $unggahanBaru = $request->file('foto_tindak_lanjut')->store('laporan-masalah/tindak-lanjut', 'local');
            }

            $laporan->update($data + [
                'ditangani_oleh' => $request->user()->id,
                'ditangani_at' => now(),
                ...($unggahanBaru ? ['foto_tindak_lanjut_path' => $unggahanBaru] : []),
            ]);
        } catch (Throwable $e) {
            if ($unggahanBaru) Storage::disk('local')->delete($unggahanBaru);
            throw $e;
        }
        if ($unggahanBaru && $fotoLama && $fotoLama !== $unggahanBaru) {
            Storage::disk('local')->delete($fotoLama);
        }

        $pelapor = $laporan->pelapor;
        $pelapor?->notify(new StatusDonasiBerubah(
            $data['status'] === 'selesai' ? 'Laporan masalah selesai ditangani' : 'Laporan masalah sedang ditangani',
            'Tiket '.$laporan->kode_tiket.' · Ada pembaruan untuk laporanmu terkait "'.$laporan->barangTerkait()?->judul.'": '.$data['tanggapan'],
            $pelapor->role === 'penerima' ? '/permintaan-saya' : '/barang-saya'
        ));

        if ($data['status'] === 'selesai') {
            NotifikasiAdmin::kirim(
                'Laporan masalah selesai ditangani petugas',
                $request->user()->name.' menyelesaikan tindak lanjut tiket '.$laporan->kode_tiket.'.',
                '/admin/laporan'
            );
        }

        LogAktivitas::catat('laporan_masalah_ditindaklanjuti_petugas', 'Tiket '.$laporan->kode_tiket.' ditandai '.$data['status']);

        return back()->with('status', 'Pembaruan laporan berhasil dikirim.');
    }
}
