@extends('auth.layout')
@section('judul', 'Tunggu Verifikasi Admin')
@section('head')
  <meta http-equiv="refresh" content="600">
@endsection
@section('isi')
  <div class="bg-white rounded-2xl shadow-sm p-8 w-full max-w-md text-center">
    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
      <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
      </svg>
    </div>
    <h2 class="text-xl font-bold text-gray-900 mb-2">Akunmu Sedang Menunggu Verifikasi</h2>
    <p class="text-gray-600 mb-6">
      Akun <strong>{{ auth()->user()->name }}</strong> sudah dibuat, tetapi masih menunggu persetujuan dari admin sebelum kamu bisa menggunakan fitur penerima.
    </p>
    <div class="space-y-3 text-left mx-auto max-w-sm">
      <div class="flex items-start gap-3 text-sm text-gray-500">
        <svg class="w-5 h-5 mt-0.5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <div>
          <div class="font-medium">Verifikasi admin</div>
          <div class="text-xs">Admin sedang memeriksa foto KTP, foto wajah bersama KTP, dan dokumenmu. Halaman ini akan diperbarui otomatis saat status akun berubah.</div>
        </div>
      </div>
    </div>
    <form method="POST" action="/keluar" class="mt-6">
      @csrf
      <button type="submit" class="w-full bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-200">Keluar</button>
    </form>
  </div>
@endsection
