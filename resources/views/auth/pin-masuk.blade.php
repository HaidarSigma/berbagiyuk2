@extends('auth.layout')
@section('judul', 'Masukkan PIN')
@section('aside')
  <div class="space-y-3">
    <span class="by-auth-aside-badge"><x-ikon nama="kunci" class="w-3.5 h-3.5" /> Kunci PIN</span>
    <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Satu langkah lagi sebelum lanjut.</h2>
    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Masukkan 6 angka PIN yang sudah kamu buat supaya akunmu tetap aman dari akses orang lain.</p>
  </div>
  <ul class="by-auth-aside-list">
    <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Cukup ketik 6 angka, bisa juga langsung tempel (paste).</span></li>
    <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Lupa PIN? Tinggal reset lewat email terdaftar.</span></li>
  </ul>
@endsection
@section('isi')
  <div>
    <h1 class="text-2xl font-extrabold text-gray-900">Masukkan PIN</h1>
    <p class="text-xs text-gray-500 mt-1">Masukkan 6 angka PIN akunmu untuk melanjutkan.</p>
  </div>

  @if ($sisa > 0)
    <div class="bg-red-50 text-red-700 text-sm rounded-xl p-3 space-y-1">
      <div class="font-semibold">Akun dikunci sementara</div>
      <div>Terlalu banyak PIN yang salah. Coba lagi dalam <b id="hitung">--:--</b>.</div>
    </div>
  @endif

  @error('pin') <p class="text-sm bg-red-50 text-red-600 rounded-xl p-3">{{ $message }}</p> @enderror

  <form method="POST" action="/pin/masuk" class="space-y-4">@csrf
    <x-pin-input name="pin" label="PIN 6 angka" :autofocus="true" :disabled="$sisa > 0" />
    <button class="by-cta-primary w-full py-2.5 disabled:opacity-50" @disabled($sisa > 0)>Lanjut</button>
  </form>

  <div class="flex items-center justify-between pt-3 border-t border-gray-100 text-sm">
    <a href="/lupa?tujuan=pin" class="font-semibold text-green-800 hover:underline">Lupa PIN?</a>
    <form method="POST" action="/keluar">@csrf<button class="text-gray-500 hover:text-gray-700">Keluar</button></form>
  </div>

  @if ($sisa > 0)
    <script nonce="{{ $cspNonce ?? '' }}">
      let sisa = {{ $sisa }};
      const hitung = document.getElementById('hitung');
      const fmt = s => Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
      hitung.textContent = fmt(sisa);
      const t = setInterval(() => {
        sisa--;
        hitung.textContent = fmt(Math.max(sisa, 0));
        if (sisa <= 0) { clearInterval(t); location.reload(); }
      }, 1000);
    </script>
  @endif
@endsection