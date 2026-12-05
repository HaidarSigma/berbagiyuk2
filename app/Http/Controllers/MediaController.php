<?php

namespace App\Http\Controllers;

use App\Models\BarangMedia;
use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Permintaan;
use App\Models\Tugas;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    // Video hanya bisa dilihat pihak yang terlibat pada barang terkait.
    public function video(BarangMedia $media)
    {
        abort_unless($media->jenis === 'video', 404);

        $u = auth()->user();
        $barang = $media->barang;
        $bolehLihat = match ($u->role) {
            'admin' => true,
            'donatur' => (int) $barang->user_id === (int) $u->id,
            'penerima' => Permintaan::where('barang_id', $barang->id)
                ->where('penerima_id', $u->id)
                ->exists(),
            'petugas' => Pengambilan::where('barang_id', $barang->id)
                ->where(fn ($query) => $query->where('status', 'baru')->orWhere(fn ($milikPetugas) => $milikPetugas
                    ->where('petugas_id', $u->id)->whereIn('status', ['ditugaskan', 'selesai'])))
                ->exists()
                || Tugas::whereHas('permintaan', fn ($query) => $query->where('barang_id', $barang->id))
                    ->where(fn ($query) => $query->where('status', 'baru')->orWhere(fn ($milikPetugas) => $milikPetugas
                        ->where('petugas_id', $u->id)->whereIn('status', ['ditugaskan', 'selesai'])))
                    ->exists(),
            default => false,
        };
        abort_unless($bolehLihat, 403);

        $berkas = Storage::disk('local')->path($media->path);
        abort_unless(is_file($berkas), 404);

        // Dicatat sekali per sesi (pemutar mengirim banyak permintaan saat memutar atau menggeser)
        $kunci = 'video_dilog_'.$media->id;
        if ($u->role === 'admin' && ! session()->has($kunci)) {
            LogAktivitas::catat('video_dibuka', 'Barang #'.$media->barang_id);
            session()->put($kunci, true);
        }

        return response()->file($berkas, ['Content-Type' => Storage::disk('local')->mimeType($media->path)]);
    }
}
