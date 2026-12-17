<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
public function handle(Request $request, Closure $next)
{
    $u = $request->user();

    if (! $u->aktif) {
        \App\Models\LogAktivitas::catat('sesi_ditolak_nonaktif');
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/masuk')->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi admin.']);
    }

    if ($u->role === 'penerima'
        && $u->status_penerima === 'menunggu'
        && (! $u->foto_verifikasi || ! $u->foto_ktp_verifikasi)) {
        return redirect()->route('penerima.verifikasi-foto');
    }

    if (! $u->hasVerifiedEmail()) return redirect()->route('verification.notice');
    if (! $u->pin) return redirect('/pin/buat');
    if (! $request->session()->get('pin_ok')) return redirect('/pin/masuk');

    if ($u->passwordPerluDiganti() && ! $request->is('password/kedaluwarsa')) {
        return redirect('/password/kedaluwarsa');
    }

if ($u->role === 'penerima') {
    if ($u->status_penerima === 'menunggu') {
        if (! $request->is('tunggu-verifikasi')) {
            return redirect('/tunggu-verifikasi');
        }
    }

    if ($u->status_penerima === 'ditolak'
        && ! $request->is('status-penerima', 'status-penerima/ajukan-ulang')) {
        return redirect('/status-penerima');
    }
}

    return $next($request);
}
}
