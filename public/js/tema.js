// Dimuat di <head> sebelum halaman digambar. Satu-satunya tempat yang menentukan kelas "dark".
(function () {
  var html = document.documentElement;
  var sistem = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');

  var tersimpan = function () {
    try { return localStorage.getItem('tema'); } catch (e) { return null; }
  };

  var terapkan = function () {
    var s = tersimpan();
    var gelap = s ? s === 'gelap' : !!(sistem && sistem.matches);
    if (html.classList.contains('dark') !== gelap) html.classList.toggle('dark', gelap);
  };

  terapkan();

  // Ikut perangkat hanya bila pengguna belum memilih sendiri
  if (sistem && sistem.addEventListener) {
    sistem.addEventListener('change', function () { if (!tersimpan()) terapkan(); });
  }

  // Tab lain mengganti tema: ikuti saat itu juga
  window.addEventListener('storage', function (e) { if (e.key === 'tema') terapkan(); });

  // Kembali ke tab ini: pastikan tema sesuai pilihan tersimpan
  document.addEventListener('visibilitychange', function () { if (!document.hidden) terapkan(); });
  window.addEventListener('pageshow', terapkan);
})();