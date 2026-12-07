@extends('auth.layout')
@section('judul', 'Buat PIN')
@section('isi')
  <h1 class="text-2xl font-bold text-green-800">Buat PIN</h1>
  <p class="text-sm text-gray-600">PIN 6 angka sebagai lapisan keamanan tambahan untuk akunmu.</p>
  @error('pin') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
  <form method="POST" action="/pin/buat" class="space-y-4">@csrf
    <x-pin-input name="pin" label="PIN 6 angka" :autofocus="true" />
    <x-pin-input name="pin_confirmation" label="Ulangi PIN" />
    <button class="w-full bg-green-800 text-white rounded-lg py-2.5 font-semibold hover:bg-green-900">Simpan PIN</button>
  </form>
@endsection