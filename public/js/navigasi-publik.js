(() => {
  if (!document.body.classList.contains('site-publik')) return;

  const halamanPublik = new Set(['/', '/cari', '/tentang']);
  let permintaanAktif = 0;

  const urlBisaDinavigasi = url =>
    url.origin === window.location.origin && halamanPublik.has(url.pathname);

  const jalankanSkripHalaman = wadah => {
    // Kebijakan CSP hanya menerima nonce dari dokumen yang sedang aktif, bukan nonce dari hasil fetch.
    const nonceAktif = document.querySelector('script[nonce]')?.nonce;
    wadah.querySelectorAll('script').forEach(scriptLama => {
      const tipe = (scriptLama.getAttribute('type') || '').trim().toLowerCase();
      if (tipe && tipe !== 'text/javascript' && tipe !== 'application/javascript') return;

      const scriptBaru = document.createElement('script');
      [...scriptLama.attributes].forEach(atribut => scriptBaru.setAttribute(atribut.name, atribut.value));
      if (nonceAktif) scriptBaru.nonce = nonceAktif;
      scriptBaru.textContent = scriptLama.textContent;
      scriptLama.replaceWith(scriptBaru);
    });
  };

  const tampilkanHalaman = (dokumen, url, simpanRiwayat) => {
    const navLama = document.querySelector('.site-publik > nav');
    const mainLama = document.querySelector('.site-publik > main');
    const navBaru = dokumen.querySelector('.site-publik > nav');
    const mainBaru = dokumen.querySelector('.site-publik > main');
    const badanBaru = dokumen.querySelector('body.site-publik');
    if (!navLama || !mainLama || !navBaru || !mainBaru || !badanBaru) return false;

    // Pertahankan tombol tema, notifikasi, dan avatar agar tidak dibuat ulang.
    const menuSaatIni = navLama.querySelector('#menuProfilWrap');
    const menuTujuan = navBaru.querySelector('#menuProfilWrap');
    document.dispatchEvent(new CustomEvent('berbagiyuk:beforepagechange'));
    if (menuSaatIni && menuTujuan) menuTujuan.replaceWith(menuSaatIni);

    navLama.replaceWith(navBaru);
    mainLama.replaceWith(mainBaru);
    document.title = dokumen.title || 'BerbagiYuk';

    if (simpanRiwayat) history.pushState({ navigasiPublik: true }, '', url.href);
    window.scrollTo(0, 0);
    jalankanSkripHalaman(mainBaru);
    document.dispatchEvent(new CustomEvent('berbagiyuk:pagechange'));
    return true;
  };

  const bukaHalaman = async (url, simpanRiwayat = true) => {
    const idPermintaan = ++permintaanAktif;
    try {
      const response = await fetch(url.href, {
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!response.ok) throw new Error(`Navigasi gagal (${response.status}).`);

      const dokumen = new DOMParser().parseFromString(await response.text(), 'text/html');
      const urlTujuan = new URL(response.url);
      if (idPermintaan !== permintaanAktif) return;
      if (!urlBisaDinavigasi(urlTujuan) || !tampilkanHalaman(dokumen, url, simpanRiwayat)) {
        window.location.assign(url.href);
      }
    } catch {
      if (idPermintaan === permintaanAktif) window.location.assign(url.href);
    }
  };

  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const tautan = event.target.closest('.site-publik > nav a[href]');
    if (!tautan || tautan.target || tautan.hasAttribute('download')) return;

    const url = new URL(tautan.href, window.location.href);
    if (!urlBisaDinavigasi(url) || url.href === window.location.href) return;

    event.preventDefault();
    bukaHalaman(url);
  });

  window.addEventListener('popstate', () => {
    const url = new URL(window.location.href);
    if (urlBisaDinavigasi(url)) bukaHalaman(url, false);
  });
})();
