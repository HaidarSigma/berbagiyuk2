<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kode Pemulihan - BerbagiYuk</title>
  @include('partials.head-asset')
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 py-10 font-sans text-gray-800">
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

      <div class="space-y-3">
        <span class="by-auth-aside-badge"><x-ikon nama="kunci" class="w-3.5 h-3.5" /> Cadangan Darurat</span>
        <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Simpan baik-baik di tempat aman.</h2>
        <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Kalau suatu saat HP hilang atau aplikasi autentikator terhapus, kode ini jadi jalan masuk cadanganmu.</p>
      </div>

      <ul class="by-auth-aside-list">
        <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Setiap kode hanya berlaku untuk satu kali pakai.</span></li>
        <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Sebaiknya dicetak atau catat di luar HP.</span></li>
      </ul>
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
      <h1 class="text-2xl font-extrabold text-gray-900">Simpan Kode Pemulihan</h1>
      <p class="text-xs text-gray-500 mt-1">Gunakan salah satu kode ini jika suatu saat tidak bisa mengakses aplikasi autentikator.</p>
    </div>

    <p class="text-xs sm:text-sm text-red-700 bg-red-50 rounded-xl p-3 leading-relaxed">Kode ini <b>hanya tampil sekali</b> dan masing-masing hanya bisa dipakai satu kali. Simpan atau cetak di tempat aman.</p>

    <div class="grid grid-cols-2 gap-2">
      @foreach ($kode as $k)
        <code class="bg-gray-100 rounded-lg px-2 py-2 text-center font-mono text-sm select-all">{{ $k }}</code>
      @endforeach
    </div>

    <div class="flex gap-2.5 pt-1">
      <button type="button" data-cetak class="flex-1 border border-gray-200 rounded-xl py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cetak</button>
      <a href="/" class="by-cta-primary flex-1 py-2.5 text-sm text-center">Sudah Disimpan</a>
    </div>
    </div>
  </div>
  @include('partials.interaksi')
  @include('partials.tombol-tema', ['melayang' => true])
</body>
</html>