<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul') - BerbagiYuk</title>
  @include('partials.head-asset')
  @yield('head')
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 font-sans text-gray-800">
  <div class="by-auth-card by-auth-split">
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

      @hasSection('aside')
        @yield('aside')
      @else
        <div class="space-y-3">
          <span class="by-auth-aside-badge"><x-ikon nama="perisai" class="w-3.5 h-3.5" /> Keamanan Akun</span>
          <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Biar akunmu tetap aman dan nyaman dipakai.</h2>
          <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Langkah singkat ini memastikan hanya kamu yang bisa masuk dan mengelola aktivitas di BerbagiYuk.</p>
        </div>

        <ul class="by-auth-aside-list">
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Data pribadi dan alamatmu nggak pernah dibuka ke publik.</span></li>
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Prosesnya cepat, nggak sampai semenit.</span></li>
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Semua riwayat berbagi dan bantuan tetap terjaga rapi.</span></li>
        </ul>
      @endif
    </aside>

    <div class="p-6 sm:p-8 space-y-4">
      <a href="/" class="flex md:hidden items-center gap-2.5 pb-2 border-b border-gray-100">
        <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-9 w-9 object-contain">
        <span>
          <span class="block text-base font-extrabold text-green-800 leading-none">BerbagiYuk</span>
          <span class="block text-[11px] text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</span>
        </span>
      </a>
      @yield('isi')
    </div>
  </div>
  @include('partials.interaksi')
  @include('partials.tombol-tema', ['melayang' => true])
</body>
</html>
