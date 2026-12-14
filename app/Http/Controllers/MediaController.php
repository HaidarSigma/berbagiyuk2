<?php

namespace App\Http\Controllers;

use App\Models\BarangMedia;
use App\Models\LogAktivitas;
use App\Models\Pengambilan;
use App\Models\Permintaan;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    // Foto pada disk publik disajikan lewat Laravel agar tidak bergantung pada symlink storage.
    public function gambar(Request $request)
    {
        $path = $request->query('path');
        abort_unless(is_string($path) && $path !== '' && strlen($path) <= 512, 404);
        abort_if(str_contains($path, "\0") || str_contains($path, '\\'), 404);

        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }
        abort_if(preg_match('#(^|/)\.\.?(/|$)#', $path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $file = realpath($disk->path($path));
        $root = realpath($disk->path(''));
        abort_unless($file && $root && is_file($file), 404);
        $prefix = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $fileForCheck = PHP_OS_FAMILY === 'Windows' ? strtolower($file) : $file;
        $prefixForCheck = PHP_OS_FAMILY === 'Windows' ? strtolower($prefix) : $prefix;
        abort_unless(str_starts_with($fileForCheck, $prefixForCheck), 404);

        return response()->file($file, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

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
