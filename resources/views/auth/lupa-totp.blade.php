@extends('auth.layout')
@section('judul', 'Verifikasi Pemulihan Staf')
@section('isi')
  <h1 class="text-2xl font-bold text-green-800">Verifikasi Staf</h1>
  <p class="text-sm text-gray-600">Masukkan kode 6 angka dari aplikasi authenticator yang sudah terhubung ke akun staf. QR tidak perlu dipindai ulang.</p>
  <p class="text-xs text-gray-500">Jika tidak bisa membuka aplikasi, masukkan salah satu kode pemulihan yang pernah disimpan.</p>
  @error('kode') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
  @if ($sisa > 0)
    <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">Terlalu banyak percobaan. Coba lagi dalam {{ ceil($sisa / 60) }} menit.</p>
  @endif
  <form method="POST" action="/lupa/totp" class="space-y-3">@csrf
    <input name="kode" autocomplete="one-time-code" maxlength="20" placeholder="Kode authenticator / pemulihan" class="w-full rounded-lg border px-3 py-2 text-center tracking-widest" required autofocus @disabled($sisa > 0)>
    <button class="w-full rounded-lg bg-green-800 py-2 font-semibold text-white disabled:bg-gray-300" @disabled($sisa > 0)>Verifikasi dan lanjutkan</button>
  </form>
  <a href="/masuk" class="block text-sm text-gray-500">← Kembali ke halaman masuk</a>
@endsection
