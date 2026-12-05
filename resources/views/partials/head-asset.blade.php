<script>
  // Tema gelap/terang — inline di <head> supaya jalan SEBELUM halaman dirender (tanpa flash)
  (function () {
    var userId = {{ auth()->check() ? auth()->id() : 'null' }};
    var key;
    if (userId !== null) {
      key = 'tema_user_' + userId;
    } else {
      var p = window.location.pathname;
      if (p.indexOf('/admin') === 0)        key = 'tema_admin';
      else if (p.indexOf('/donatur') === 0)  key = 'tema_donatur';
      else if (p.indexOf('/petugas') === 0)  key = 'tema_petugas';
      else                                   key = 'tema_default';
    }
    window.__temaKey = key;

    var simpan = null;
    try { simpan = localStorage.getItem(key); } catch (e) {}
    if (simpan === 'gelap') {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }

    // Toggle saat tombol diklik (event delegation)
    document.addEventListener('click', function (e) {
      if (!e.target.closest('#tema-toggle')) return;
      var gelap = !document.documentElement.classList.contains('dark');
      document.documentElement.classList.toggle('dark', gelap);
      try { localStorage.setItem(window.__temaKey, gelap ? 'gelap' : 'terang'); } catch (x) {}
    });
  })();
</script>
<link rel="icon" type="image/png" href="{{ asset('img/logo-berbagiyuk.png') }}?v={{ @filemtime(public_path('img/logo-berbagiyuk.png')) }}">
<link rel="preload" href="{{ asset('fonts/LDIoaomQNQcsA88c7O9yZ4KMCoOg4Ko20yw.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/kursor-ui.css') }}?v={{ @filemtime(public_path('css/kursor-ui.css')) }}">
<link rel="stylesheet" href="{{ asset('css/interaksi.css') }}?v={{ @filemtime(public_path('css/interaksi.css')) }}">
<link rel="stylesheet" href="{{ asset('css/situs-berbagi.css') }}?v={{ @filemtime(public_path('css/situs-berbagi.css')) }}">
<link rel="stylesheet" href="{{ asset('css/laporan-masalah.css') }}?v={{ @filemtime(public_path('css/laporan-masalah.css')) }}">
<script src="{{ asset('js/umum.js') }}?v={{ @filemtime(public_path('js/umum.js')) }}" defer></script>
<script src="{{ asset('js/navigasi-publik.js') }}?v={{ @filemtime(public_path('js/navigasi-publik.js')) }}" defer></script>
