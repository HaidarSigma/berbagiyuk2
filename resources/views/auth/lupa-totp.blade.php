@extends('auth.layout')
@section('judul', 'Verifikasi Pemulihan Staf')
@section('isi')
  <div>
    <h1 class="text-2xl font-extrabold text-gray-900">Verifikasi Staf</h1>
    <p class="text-xs text-gray-500 mt-1">Masukkan kode 6 angka dari aplikasi autentikator atau salah satu kode pemulihan yang pernah disimpan.</p>
  </div>
  @error('kode') <p class="text-sm bg-red-50 text-red-600 rounded-xl p-3">{{ $message }}</p> @enderror
  @if ($sisa > 0)
    <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">Terlalu banyak percobaan. Coba lagi dalam {{ ceil($sisa / 60) }} menit.</p>
  @endif
  <form method="POST" action="/lupa/totp" class="space-y-4">@csrf
    <input name="kode" autocomplete="one-time-code" maxlength="20" placeholder="000000" class="w-full rounded-xl border px-3.5 py-2.5 text-center font-mono text-xl tracking-[0.25em]" required autofocus @disabled($sisa > 0)>
    <button class="by-cta-primary w-full py-2.5 disabled:opacity-50" @disabled($sisa > 0)>Verifikasi &amp; Lanjutkan</button>
  </form>
  <div class="pt-3 border-t border-gray-100 text-center">
    <a href="/masuk" class="text-sm text-gray-500 hover:text-gray-700">← Kembali ke halaman masuk</a>
  </div>
@endsection
