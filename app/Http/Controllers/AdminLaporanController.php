<?php

namespace App\Http\Controllers;

use App\Models\LaporanMasalah;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Notifications\StatusDonasiBerubah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLaporanController extends Controller
{
    public function index()
    {
        return view('admin.laporan', [
            'daftar' => LaporanMasalah::with(['permintaan.barang', 'permintaan.penerima', 'pengambilan.barang', 'pelapor', 'penangan', 'petugasDitugaskan'])
                ->latest()->paginate(20),
            'petugas' => User::where('role', 'petugas')->where('aktif', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function ubah(Request $request, LaporanMasalah $laporan)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['ditangani', 'selesai'])],
            'tanggapan' => ['required', 'string', 'min:5', 'max:1000'],
            'petugas_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'petugas')->where('aktif', true))],
        ]);
        $petugasId = $data['petugas_id'] ?? null;
        unset($data['petugas_id']);
        if ($petugasId && $data['status'] === 'selesai') {
            return back()->withErrors(['petugas_id' => 'Tandai laporan sedang ditangani saat menugaskan petugas.'])->withInput();
        }

        $laporan->update($data + [
            'ditangani_oleh' => $request->user()->id,
            'ditugaskan_ke' => $petugasId,
            'ditangani_at' => now(),
        ]);

        if ($laporan->petugasDitugaskan) {
            $laporan->petugasDitugaskan->notify(new StatusDonasiBerubah(
                'Laporan perlu ditindaklanjuti',
                'Tiket '.$laporan->kode_tiket.' · Admin menugaskan laporan untuk barang "'.$laporan->barangTerkait()?->judul.'" kepadamu.',
                '/petugas/laporan'
            ));
        }
        $laporan->pelapor?->notify(new StatusDonasiBerubah(
            $data['status'] === 'selesai' ? 'Laporan masalah selesai' : 'Laporan masalah sedang ditangani',
            'Tiket '.$laporan->kode_tiket.' · Ada pembaruan untuk laporanmu: '.$laporan->barangTerkait()?->judul.'. '.$data['tanggapan'],
            $laporan->pelapor->role === 'penerima' ? '/permintaan-saya' : ($laporan->pelapor->role === 'donatur' ? '/barang-saya' : '/petugas/pengiriman')
        ));
        LogAktivitas::catat('laporan_masalah_diperbarui', 'Tiket '.$laporan->kode_tiket.' ditandai '.$data['status']);

        return back()->with('status', 'Tindak lanjut laporan berhasil disimpan.');
    }
}
