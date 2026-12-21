@extends('auth.layout')
@section('judul', 'Verifikasi 2 Langkah')
@section('aside')
  <div class="space-y-3">
    <span class="by-auth-aside-badge"><x-ikon nama="perisai" class="w-3.5 h-3.5" /> Verifikasi 2 Langkah</span>
    <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Pastikan memang kamu yang masuk.</h2>
    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Buka aplikasi autentikator di HP-mu (seperti Google Authenticator), lalu masukkan 6 angka yang tampil.</p>
  </div>
  <ul class="by-auth-aside-list">
    <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Kode berganti otomatis setiap 30 detik.</span></li>
    <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>HP tertinggal atau hilang? Pakai salah satu kode pemulihan.</span></li>
  </ul>
@endsection
@section('isi')
  <div>
    <h1 class="text-2xl font-extrabold text-gray-900">Verifikasi 2 Langkah</h1>
    <p class="text-xs text-gray-500 mt-1">Masukkan kode 6 angka dari aplikasi autentikator. Jika HP tidak ada, pakai salah satu kode pemulihan.</p>
  </div>

  @if (session('status'))<p class="text-sm text-green-800 bg-green-50 rounded-xl p-3">{{ session('status') }}</p>@endif
  @error('kode')<p class="text-sm text-red-600 bg-red-50 rounded-xl p-3">{{ $message }}</p>@enderror

  @if ($sisa > 0)
    <p class="text-sm text-red-700 bg-red-50 rounded-xl p-3">Terlalu banyak percobaan. Coba lagi dalam <b id="hitung">{{ $sisa }}</b> detik.</p>
  @endif

  <form method="POST" action="/totp/verifikasi" class="space-y-4">
    @csrf
    <div class="space-y-1.5">
      <label for="kodeTotp" class="block text-xs font-semibold text-gray-600">Kode autentikator atau pemulihan</label>
      <input id="kodeTotp" name="kode" autocomplete="one-time-code" maxlength="20" placeholder="000000"
             class="w-full border rounded-xl px-3.5 py-2.5 text-center font-mono text-xl tracking-[0.25em]" required autofocus @disabled($sisa > 0)>
    </div>
    <button class="by-cta-primary w-full py-2.5 disabled:opacity-50" @disabled($sisa > 0)>Verifikasi</button>
  </form>

  <form method="POST" action="/keluar" class="pt-3 border-t border-gray-100 text-center">
    @csrf
    <button class="text-sm text-gray-500 hover:text-gray-700">Keluar</button>
  </form>

  @if ($sisa > 0)
    <script nonce="{{ $cspNonce ?? '' }}">
      let s = {{ $sisa }};
      const el = document.getElementById('hitung');
      const t = setInterval(() => { s--; if (s <= 0) { clearInterval(t); location.reload(); } else { el.textContent = s; } }, 1000);
    </script>
  @endif
@endsection