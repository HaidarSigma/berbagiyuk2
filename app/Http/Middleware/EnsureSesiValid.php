<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSesiValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $dipulihkanDariCookie = Auth::viaRemember();

            // Cookie "ingat saya" membuat sesi baru; tokennya diputar saat reset
            // keamanan, jadi sesi pulih ini aman untuk diarahkan ke verifikasi PIN.
            if (! $request->session()->has('sesi_versi') && $dipulihkanDariCookie) {
                $request->session()->put('sesi_versi', (int) $user->sesi_versi);
            }

            $versiBerubah = (int) $request->session()->get('sesi_versi', -1)
                !== (int) $user->sesi_versi;

            // Pastikan sesi yang dicabut tetap ditolak, termasuk pada halaman publik
            // yang tidak memakai middleware PIN.
            // Sesi dari recaller baru ditulis ke tabel oleh StartSession setelah
            // middleware selesai, jadi pada request pemulihan barisnya belum ada.
            $sesiDihapus = ! $dipulihkanDariCookie
                && config('session.driver') === 'database'
                && ! DB::table(config('session.table', 'sessions'))
                    ->where('id', $request->session()->getId())
                    ->where('user_id', $user->id)
                    ->exists();

            if ($versiBerubah || $sesiDihapus) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Sesimu telah berakhir. Silakan masuk lagi.',
                ])->header('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate')
                    ->header('Pragma', 'no-cache')
                    ->header('Expires', '0');
            }
        }

        $response = $next($request);

        if ($user) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
