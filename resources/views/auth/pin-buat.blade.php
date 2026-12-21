@extends('auth.layout')
@section('judul', 'Buat PIN')
@section('isi')
  <div>
    <h1 class="text-2xl font-extrabold text-gray-900">Buat PIN</h1>
    <p class="text-xs text-gray-500 mt-1">Buat 6 angka PIN untuk menjaga keamanan akunmu.</p>
  </div>
  @error('pin') <p class="text-sm bg-red-50 text-red-600 rounded-xl p-3">{{ $message }}</p> @enderror
  <form method="POST" action="/pin/buat" class="space-y-4">@csrf
    <x-pin-input name="pin" label="PIN 6 angka" :autofocus="true" />
    <x-pin-input name="pin_confirmation" label="Ulangi PIN" />
    <button class="by-cta-primary w-full py-2.5">Simpan PIN</button>
  </form>
@endsection