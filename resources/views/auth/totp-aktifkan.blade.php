<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Aktifkan Verifikasi 2 Langkah - BerbagiYuk</title>
  @include('partials.head-asset')
  <script src="{{ asset('vendor/qrcodejs/qrcode.min.js') }}"></script>
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 py-10 font-sans text-gray-800">
  <div class="by-auth-card by-auth-split by-auth-split-daftar">
    <aside class="by-auth-aside">
      <div class="flex items-center gap-3">
        <div class="h-11 w-11 rounded-2xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
          <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="Logo BerbagiYuk" class="h-full w-full object-contain">
        </div>
        <div>
          <div class="text-lg font-extrabold leading-none text-green-900 dark:text-white">BerbagiYuk</div>
          <div class="text-[11px] mt-0.5 text-gray-600 dark:text-gray-300">Berbagi Sedikit, Berarti Banyak.</div>
        </div>
      </div>

      <div class="space-y-3">
        <span class="by-auth-aside-badge"><x-ikon nama="perisai" class="w-3.5 h-3.5" /> Keamanan Staf</span>
        <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Pasang autentikator sebelum mulai bertugas.</h2>
        <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Akun {{ auth()->user()->role === 'admin' ? 'admin' : 'petugas' }} dilindungi verifikasi 2 langkah supaya data warga dan donasi tetap aman.</p>
      </div>

      <ol class="text-sm text-gray-600 dark:text-gray-300 list-decimal ml-4 space-y-1.5">
        <li>Buka aplikasi autentikator di HP (Google Authenticator, Microsoft Authenticator, atau Aegis).</li>
        <li>Pindai kode QR di samping, atau ketik kunci manualnya.</li>
        <li>Masukkan 6 angka yang muncul untuk mengaktifkan.</li>
      </ol>
    </aside>

    <div class="p-6 sm:p-8 space-y-4">
      <a href="/" class="flex md:hidden items-center gap-2.5 pb-2 border-b border-gray-100">
        <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-9 w-9 object-contain">
        <span>
          <span class="block text-base font-extrabold text-green-800 leading-none">BerbagiYuk</span>
          <span class="block text-[11px] text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</span>
        </span>
      </a>

      <div>
        <h1 class="text-2xl font-extrabold text-gray-900">Aktifkan Verifikasi 2 Langkah</h1>
        <p class="text-xs text-gray-500 mt-1">Pindai QR di bawah, lalu masukkan kode 6 angka dari aplikasi.</p>
      </div>

    <div class="qr-backplate shadow-sm border border-gray-100">
      <div id="qr" class="flex justify-center"></div>
    </div>

    <div class="text-center text-xs text-gray-500 space-y-1">
      <div>Kunci manual:</div>
      <code class="inline-block select-all break-all bg-gray-100 rounded-lg px-2.5 py-1 font-mono text-xs sm:text-sm">{{ trim(chunk_split($rahasia, 4, ' ')) }}</code>
    </div>

    <form method="POST" action="/totp/aktifkan" class="space-y-3">
      @csrf
      @error('kode')<p class="text-sm text-red-600 bg-red-50 rounded-xl p-3">{{ $message }}</p>@enderror
      <input name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000"
             class="w-full border rounded-xl px-3.5 py-2.5 text-center font-mono text-xl tracking-[0.25em]" required autofocus>
      <button class="by-cta-primary w-full py-2.5">Aktifkan</button>
    </form>

    <form method="POST" action="/keluar" class="pt-3 border-t border-gray-100 text-center">
      @csrf
      <button class="text-sm text-gray-500 hover:text-gray-700">Keluar</button>
    </form>
    </div>
  </div>

  <script nonce="{{ $cspNonce ?? '' }}">
    new QRCode(document.getElementById('qr'), {
      text: @json($uri),
      width: 180,
      height: 180,
      colorDark: '#000000',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
  </script>
  @include('partials.interaksi')
  @include('partials.tombol-tema', ['melayang' => true])
</body>
</html>