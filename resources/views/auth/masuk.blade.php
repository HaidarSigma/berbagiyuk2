<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - BerbagiYuk</title>
  @include('partials.head-asset')
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 font-sans text-gray-800">
  <a href="/" aria-label="Kembali ke Beranda" class="fixed left-4 top-4 z-50 inline-flex items-center gap-2 rounded-full border border-green-200 bg-white/90 px-4 py-2 text-sm font-semibold text-green-800 shadow-sm hover:bg-green-50">
    <span aria-hidden="true">←</span><span>Beranda</span>
  </a>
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
        <span class="by-auth-aside-badge"><x-ikon nama="tunas" class="w-3.5 h-3.5" /> Berbagi Tanpa Ribet</span>
        <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Masih layak pakai? Jangan dibuang, bagikan saja.</h2>
        <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Di sini, barang yang sudah jarang kamu pakai bisa langsung ketemu orang yang benar-benar butuh.</p>
      </div>

      <ul class="by-auth-aside-list">
        <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Gratis sepenuhnya, nggak ada biaya apa pun.</span></li>
        <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Nggak perlu repot antar—petugas kami yang jemput.</span></li>
        <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Barang dan penerimanya dicek dulu biar aman &amp; tepat sasaran.</span></li>
      </ul>
    </aside>

    <form method="POST" action="/masuk" class="p-5 sm:p-8 space-y-4">
      @csrf
      <div class="flex md:hidden items-center gap-3 pb-3 border-b border-gray-100">
        <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="Logo BerbagiYuk" class="h-11 w-11 object-contain">
        <div>
          <div class="text-lg font-extrabold text-green-800 leading-none">BerbagiYuk</div>
          <div class="text-[11px] text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</div>
        </div>
      </div>

      <div>
        <h1 class="text-2xl font-extrabold text-gray-900">Masuk ke Akun</h1>
        <p class="text-xs text-gray-500 mt-1">Lanjutkan aksi berbagi atau pantau permintaanmu.</p>
      </div>

      @if (session('status')) <p class="text-sm bg-green-50 text-green-800 rounded-lg p-3">{{ session('status') }}</p> @endif
      @if (session('login_cooldown'))
        <div id="alertLoginCooldown" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert" aria-live="assertive">
          Terlalu banyak percobaan masuk. Coba lagi dalam <b id="loginCooldown">{{ (int) session('login_cooldown') }}</b> detik.
        </div>
      @else
        @error('email') <p class="text-sm bg-red-50 text-red-600 rounded-lg p-3">{{ $message }}</p> @enderror
      @endif

      <div class="space-y-3">
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" class="w-full border rounded-xl px-3.5 py-2.5 text-sm" required>
        <div class="relative">
          <input id="password" type="password" name="password" placeholder="Password" class="w-full border rounded-xl px-3.5 py-2.5 pr-20 text-sm" required>
          <button type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false" aria-label="Lihat password" class="absolute inset-y-0 right-3 text-xs font-semibold text-green-800">Lihat</button>
        </div>
      </div>

      <label class="flex items-center gap-2 text-sm text-gray-600">
        <input type="checkbox" name="ingat_saya" value="1" class="rounded border-gray-300 text-green-800 focus:ring-green-800" {{ old('ingat_saya') ? 'checked' : '' }}>
        Ingatkan saya
      </label>
      <button id="tombolMasuk" class="by-cta-primary w-full py-2.5">Masuk</button>
      <div class="pt-1 space-y-1.5 text-sm text-center">
        <p><a href="/lupa" class="text-green-800 font-semibold hover:underline">Lupa password?</a></p>
        <p class="text-gray-500">Belum punya akun? <a href="/daftar" class="text-green-800 font-semibold hover:underline">Daftar</a></p>
      </div>
    </form>
  </div>
  @include('partials.tombol-tema', ['melayang' => true])
  <script nonce="{{ $cspNonce ?? '' }}">
    const hitungCooldown = document.getElementById('loginCooldown');
    const alertLoginCooldown = document.getElementById('alertLoginCooldown');
    const tombolMasuk = document.getElementById('tombolMasuk');
    if (hitungCooldown && tombolMasuk) {
      let sisa = Math.max(0, Number(hitungCooldown.textContent) || 0);
      tombolMasuk.disabled = sisa > 0;
      tombolMasuk.classList.toggle('opacity-60', sisa > 0);
      const timerCooldown = window.setInterval(() => {
        sisa = Math.max(0, sisa - 1);
        hitungCooldown.textContent = String(sisa);
        if (sisa === 0) {
          tombolMasuk.disabled = false;
          tombolMasuk.classList.remove('opacity-60');
          alertLoginCooldown?.remove();
          window.clearInterval(timerCooldown);
        }
      }, 1000);
    }

    document.querySelectorAll('[data-password-toggle]').forEach(button => {
      button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;

        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        button.textContent = tampil ? 'Sembunyikan' : 'Lihat';
        button.setAttribute('aria-pressed', String(tampil));
        button.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Lihat password');
      });
    });
  </script>
</body>
</html>
