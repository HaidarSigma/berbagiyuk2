(() => {
  const gerakDikurangi = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const jeda = ms => new Promise(resolve => window.setTimeout(resolve, gerakDikurangi() ? 0 : ms));
  let permintaanAktif = 0;
  let cadanganKonten = null;

  const cocokSitusFetch = pathname => (
    pathname === '/'
    || pathname === '/cari'
    || pathname === '/berita'
    || pathname === '/kebutuhan'
    || pathname === '/tentang'
    || pathname === '/aturan'
    || pathname === '/bantuan'
    || pathname === '/privasi'
    || pathname === '/notifikasi'
    || pathname === '/permintaan-saya'
    || /^\/barang\/\d+$/.test(pathname)
    || /^\/berita\/\d+$/.test(pathname)
  );

  const kartuGrid = jumlah => Array.from({ length: jumlah }, () => `
    <div class="by-skeleton-card">
      <div class="by-skeleton by-sk-img"></div>
      <div class="p-3.5 space-y-2.5">
        <div class="by-skeleton by-sk-line"></div>
        <div class="by-skeleton by-sk-line-sm"></div>
      </div>
    </div>
  `).join('');

  const kartuBaris = jumlah => Array.from({ length: jumlah }, () => `
    <div class="by-skeleton-card p-4 flex items-start gap-3.5">
      <div class="by-skeleton by-sk-icon"></div>
      <div class="flex-1 space-y-2">
        <div class="by-skeleton by-sk-title"></div>
        <div class="by-skeleton by-sk-line"></div>
        <div class="by-skeleton by-sk-line-sm"></div>
      </div>
    </div>
  `).join('');

  const kartuVerifikasi = jumlah => Array.from({ length: jumlah }, () => `
    <div class="by-skeleton-card p-4 flex flex-col lg:flex-row gap-4">
      <div class="by-skeleton by-sk-media lg:w-64 shrink-0"></div>
      <div class="flex-1 space-y-2.5">
        <div class="by-skeleton by-sk-title"></div>
        <div class="by-skeleton by-sk-line-md"></div>
        <div class="by-skeleton by-sk-line"></div>
        <div class="by-skeleton by-sk-line-sm"></div>
      </div>
      <div class="lg:w-64 space-y-2 shrink-0">
        <div class="by-skeleton by-sk-input"></div>
        <div class="by-skeleton by-sk-input"></div>
      </div>
    </div>
  `).join('');

  const tabelSkeleton = (baris = 5) => `
    <div class="by-skeleton-card p-4 space-y-3">
      <div class="by-skeleton by-sk-line-md"></div>
      ${Array.from({ length: baris }, () => '<div class="by-skeleton by-sk-row"></div>').join('')}
    </div>
  `;

  const skeletonUntukRute = pathname => {
    // -------- Panel Admin --------
    if (pathname === '/admin') {
      return `
        <div class="space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat dashboard admin">
          <div class="flex flex-col sm:flex-row sm:justify-between gap-4">
            <div class="space-y-2">
              <div class="by-skeleton by-sk-line-sm" style="width:9rem"></div>
              <div class="by-skeleton by-sk-heading"></div>
              <div class="by-skeleton by-sk-line-md" style="width:18rem"></div>
            </div>
            <div class="flex gap-2">
              <div class="by-skeleton by-sk-btn"></div>
              <div class="by-skeleton by-sk-btn"></div>
            </div>
          </div>
          <div class="panel-admin-stat-grid">
            ${Array.from({ length: 5 }, () => '<div class="by-skeleton by-sk-stat"></div>').join('')}
          </div>
          <div class="by-skeleton by-sk-chart"></div>
          <div class="panel-admin-sections">
            ${tabelSkeleton(3)}
            ${tabelSkeleton(4)}
          </div>
        </div>
      `;
    }

    if (pathname === '/admin/barang/kelola') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat kelola barang">
          <div class="flex gap-2">
            <div class="by-skeleton by-sk-pill"></div>
            <div class="by-skeleton by-sk-pill" style="width:8.5rem"></div>
          </div>
          ${kartuVerifikasi(3)}
        </div>
      `;
    }

    if (pathname === '/admin/barang/arsip') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat arsip barang">
          <div class="by-skeleton by-sk-banner-sm"></div>
          <div class="by-skeleton by-sk-filter"></div>
          ${tabelSkeleton(6)}
        </div>
      `;
    }

    if (pathname === '/admin/barang' || pathname === '/admin/penerima' || pathname === '/admin/permintaan') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman verifikasi">
          <div class="by-skeleton by-sk-banner-sm"></div>
          ${kartuVerifikasi(3)}
        </div>
      `;
    }

    if (pathname === '/admin/pengiriman') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat riwayat pengiriman">
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            ${Array.from({ length: 4 }, () => '<div class="by-skeleton by-sk-stat"></div>').join('')}
          </div>
          <div class="flex flex-wrap gap-2">
            ${Array.from({ length: 7 }, () => '<div class="by-skeleton by-sk-pill"></div>').join('')}
          </div>
          <div class="by-skeleton by-sk-filter"></div>
          ${tabelSkeleton(5)}
        </div>
      `;
    }

    if (pathname === '/admin/pengguna') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat kelola pengguna">
          <div class="flex gap-3">
            <div class="by-skeleton by-sk-pill"></div>
            <div class="by-skeleton by-sk-pill"></div>
          </div>
          <div class="by-skeleton by-sk-filter"></div>
          ${tabelSkeleton(5)}
        </div>
      `;
    }

    if (pathname === '/admin/log') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat log aktivitas">
          <div class="grid sm:grid-cols-2 gap-4">
            <div class="by-skeleton by-sk-stat"></div>
            <div class="by-skeleton by-sk-stat"></div>
          </div>
          ${tabelSkeleton(6)}
        </div>
      `;
    }

    if (pathname === '/admin/nik-demo' || pathname === '/admin/backup') {
      return `
        <div class="space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat data admin">
          <div class="grid gap-5 lg:grid-cols-2">
            <div class="by-skeleton by-sk-hero" style="height:12rem"></div>
            <div class="by-skeleton by-sk-hero" style="height:12rem"></div>
          </div>
          ${tabelSkeleton(4)}
        </div>
      `;
    }

    if (pathname === '/admin/kebutuhan' || pathname === '/admin/berita') {
      return `
        <div class="space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat pengelolaan konten">
          <div class="by-skeleton by-sk-hero" style="height:13rem"></div>
          ${kartuBaris(3)}
        </div>
      `;
    }

    if (pathname.startsWith('/admin')) {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman admin">
          <div class="by-skeleton by-sk-banner-sm"></div>
          ${kartuBaris(4)}
        </div>
      `;
    }

    // -------- Panel Petugas --------
    if (pathname === '/petugas') {
      return `
        <div class="space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat beranda petugas">
          <div class="flex flex-col sm:flex-row sm:justify-between gap-4">
            <div class="space-y-2">
              <div class="by-skeleton by-sk-line-sm" style="width:8rem"></div>
              <div class="by-skeleton by-sk-heading"></div>
              <div class="by-skeleton by-sk-line-md" style="width:17rem"></div>
            </div>
            <div class="flex gap-2">
              <div class="by-skeleton by-sk-btn"></div>
              <div class="by-skeleton by-sk-btn"></div>
            </div>
          </div>
          <div class="panel-stats-grid">
            ${Array.from({ length: 6 }, () => '<div class="by-skeleton by-sk-stat"></div>').join('')}
          </div>
          <div class="by-skeleton by-sk-chart"></div>
          <div class="grid gap-3 md:grid-cols-2">
            <div class="by-skeleton by-sk-side"></div>
            <div class="by-skeleton by-sk-side"></div>
          </div>
        </div>
      `;
    }

    if (pathname === '/petugas/pengambilan' || pathname === '/petugas/pengiriman') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat daftar tugas petugas">
          <div class="by-skeleton by-sk-title"></div>
          ${kartuVerifikasi(2)}
          <div class="by-skeleton by-sk-title"></div>
          ${kartuBaris(2)}
        </div>
      `;
    }

    if (pathname === '/petugas/riwayat') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat riwayat petugas">
          <div class="flex gap-2">
            <div class="by-skeleton by-sk-pill"></div>
            <div class="by-skeleton by-sk-pill"></div>
          </div>
          ${kartuBaris(4)}
        </div>
      `;
    }

    if (pathname.startsWith('/petugas')) {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman petugas">
          <div class="by-skeleton by-sk-banner-sm"></div>
          ${kartuBaris(4)}
        </div>
      `;
    }

    // -------- Halaman Publik & Pengguna --------
    if (pathname === '/cari') {
      return `
        <div class="space-y-6" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman cari barang">
          <div class="by-skeleton by-sk-banner"></div>
          <div class="by-skeleton by-sk-filter"></div>
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            ${kartuGrid(8)}
          </div>
        </div>
      `;
    }

    if (/^\/barang\/\d+$/.test(pathname)) {
      return `
        <div class="space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat detail barang">
          <div class="by-skeleton by-sk-line-sm" style="width:9rem"></div>
          <div class="grid lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 by-skeleton-card">
              <div class="by-skeleton by-sk-img-lg"></div>
              <div class="p-6 space-y-3">
                <div class="by-skeleton by-sk-heading"></div>
                <div class="by-skeleton by-sk-line"></div>
                <div class="by-skeleton by-sk-line-md"></div>
                <div class="by-skeleton by-sk-line-sm"></div>
              </div>
            </div>
            <div class="by-skeleton-card p-5 space-y-3">
              <div class="by-skeleton by-sk-title"></div>
              <div class="by-skeleton by-sk-line"></div>
              <div class="by-skeleton by-sk-side"></div>
              <div class="by-skeleton by-sk-input"></div>
            </div>
          </div>
        </div>
      `;
    }

    if (pathname === '/berita') {
      return `
        <div class="space-y-6" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman berita">
          <div class="by-skeleton by-sk-banner"></div>
          <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            ${kartuGrid(6)}
          </div>
        </div>
      `;
    }

    if (/^\/berita\/\d+$/.test(pathname)) {
      return `
        <div class="max-w-3xl mx-auto space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat artikel berita">
          <div class="by-skeleton by-sk-line-sm" style="width:7rem"></div>
          <div class="by-skeleton by-sk-line-sm" style="width:10rem"></div>
          <div class="by-skeleton by-sk-heading" style="width:85%"></div>
          <div class="by-skeleton by-sk-img-lg" style="border-radius:1rem"></div>
          <div class="space-y-2.5 pt-2">
            <div class="by-skeleton by-sk-line"></div>
            <div class="by-skeleton by-sk-line"></div>
            <div class="by-skeleton by-sk-line-md"></div>
          </div>
        </div>
      `;
    }

    if (pathname === '/kebutuhan') {
      return `
        <div class="space-y-8" data-by-skeleton-root aria-busy="true" aria-label="Memuat kebutuhan mendesak">
          <div class="by-skeleton by-sk-banner"></div>
          <div class="space-y-3">
            <div class="by-skeleton by-sk-title"></div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
              ${kartuGrid(6)}
            </div>
          </div>
        </div>
      `;
    }

    if (pathname === '/tentang') {
      return `
        <div class="space-y-10" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman tentang kami">
          <div class="by-skeleton by-sk-banner"></div>
          <div class="space-y-4">
            <div class="by-skeleton by-sk-title"></div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
              ${Array.from({ length: 5 }, () => '<div class="by-skeleton by-sk-tile" style="height:8.5rem"></div>').join('')}
            </div>
          </div>
          <div class="grid lg:grid-cols-2 gap-6">
            <div class="space-y-2.5">${Array.from({ length: 4 }, () => '<div class="by-skeleton by-sk-row"></div>').join('')}</div>
            <div class="by-skeleton by-sk-hero" style="height:19rem"></div>
          </div>
        </div>
      `;
    }

    if (pathname === '/aturan') {
      return `
        <div class="max-w-5xl mx-auto space-y-6" data-by-skeleton-root aria-busy="true" aria-label="Memuat aturan barang">
          <div class="by-skeleton by-sk-banner"></div>
          <div class="grid gap-6 lg:grid-cols-2">
            <div class="by-skeleton by-sk-hero"></div>
            <div class="by-skeleton by-sk-hero"></div>
          </div>
          <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            ${Array.from({ length: 6 }, () => '<div class="by-skeleton by-sk-side"></div>').join('')}
          </div>
        </div>
      `;
    }

    if (pathname === '/bantuan' || pathname === '/privasi') {
      return `
        <div class="max-w-5xl mx-auto space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman informasi">
          <div class="by-skeleton by-sk-banner"></div>
          ${kartuBaris(4)}
        </div>
      `;
    }

    if (pathname === '/notifikasi' || pathname === '/permintaan-saya' || pathname === '/barang-saya') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat daftar aktivitas">
          <div class="flex justify-between items-center">
            <div class="by-skeleton by-sk-heading"></div>
            <div class="by-skeleton by-sk-pill"></div>
          </div>
          <div class="by-skeleton by-sk-filter"></div>
          ${kartuBaris(4)}
        </div>
      `;
    }

    if (pathname === '/status-penerima') {
      return `
        <div class="max-w-md mx-auto space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat status verifikasi">
          <div class="by-skeleton-card p-6 space-y-3">
            <div class="by-skeleton by-sk-heading"></div>
            <div class="by-skeleton by-sk-icon"></div>
            <div class="by-skeleton by-sk-pill"></div>
            <div class="by-skeleton by-sk-line"></div>
            <div class="by-skeleton by-sk-line-md"></div>
          </div>
        </div>
      `;
    }

    if (pathname === '/pengaturan') {
      return `
        <div class="max-w-3xl mx-auto space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat pengaturan akun">
          <div class="by-skeleton-card p-5 sm:p-6 space-y-4">
            <div class="by-skeleton by-sk-heading" style="width:11rem"></div>
            <div class="flex flex-wrap gap-2">
              ${Array.from({ length: 4 }, () => '<div class="by-skeleton by-sk-pill"></div>').join('')}
            </div>
            <div class="by-skeleton by-sk-line-sm" style="width:14rem"></div>
          </div>
          <div class="by-skeleton-card p-6 space-y-4">
            <div class="flex items-center gap-4">
              <div class="by-skeleton by-sk-avatar"></div>
              <div class="flex-1 space-y-2">
                <div class="by-skeleton by-sk-title"></div>
                <div class="by-skeleton by-sk-line-sm"></div>
              </div>
            </div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-side"></div>
          </div>
        </div>
      `;
    }

    if (pathname === '/berbagi') {
      return `
        <div class="by-berbagi-wrap" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman bagikan barang">
          <div class="by-skeleton" style="height:9.5rem;border-radius:1.5rem 1.5rem 0 0"></div>
          <div class="by-berbagi-card space-y-6">
            <div class="space-y-3">
              <div class="by-skeleton by-sk-title" style="width:16rem"></div>
              <div class="by-campaign-grid">
                <div class="by-skeleton by-sk-input"></div>
                <div class="by-skeleton by-sk-input" style="height:3.6rem"></div>
              </div>
            </div>
            <div class="by-berbagi-divider"></div>
            <div class="space-y-3">
              <div class="by-skeleton by-sk-title" style="width:14rem"></div>
              <div class="by-item-panel">
                <div class="by-item-grid">
                  <div class="by-fields-col">
                    <div class="by-skeleton by-sk-input"></div>
                    <div class="grid grid-cols-2 gap-3">
                      <div class="by-skeleton by-sk-input"></div>
                      <div class="by-skeleton by-sk-input"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                      <div class="by-skeleton by-sk-input"></div>
                      <div class="by-skeleton by-sk-input"></div>
                    </div>
                    <div class="by-skeleton by-sk-side" style="height:5.5rem"></div>
                  </div>
                  <div class="by-media-box">
                    <div class="by-skeleton by-sk-line-md"></div>
                    <div class="by-upload-grid">
                      <div class="by-skeleton" style="height:6.75rem;border-radius:.85rem"></div>
                      <div class="by-skeleton" style="height:6.75rem;border-radius:.85rem"></div>
                      <div class="by-skeleton" style="height:6.75rem;border-radius:.85rem"></div>
                    </div>
                    <div class="by-skeleton by-sk-btn" style="width:100%"></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="by-berbagi-divider"></div>
            <div class="space-y-3">
              <div class="by-skeleton by-sk-title" style="width:12rem"></div>
              <div class="by-lokasi-bar">
                <div class="by-skeleton by-sk-input"></div>
                <div class="by-skeleton by-sk-btn" style="width:100%"></div>
              </div>
              <div class="by-skeleton" style="height:16rem;border-radius:.85rem"></div>
            </div>
          </div>
        </div>
      `;
    }

    if (/^\/barang-saya\/\d+\/ubah$/.test(pathname)) {
      return `
        <div class="max-w-2xl mx-auto space-y-5" data-by-skeleton-root aria-busy="true" aria-label="Memuat formulir barang">
          <div class="by-skeleton by-sk-banner-sm"></div>
          <div class="by-skeleton-card p-6 space-y-4">
            <div class="by-skeleton by-sk-title"></div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-side"></div>
            <div class="by-skeleton by-sk-btn" style="width:100%"></div>
          </div>
        </div>
      `;
    }

    return `
      <div class="space-y-10" data-by-skeleton-root aria-busy="true" aria-label="Memuat beranda">
        <div class="by-skeleton by-sk-hero"></div>
        <div class="space-y-4">
          <div class="by-skeleton by-sk-title"></div>
          <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            ${Array.from({ length: 8 }, () => '<div class="by-skeleton by-sk-tile"></div>').join('')}
          </div>
        </div>
        <div class="grid lg:grid-cols-3 gap-6 items-start">
          <div class="lg:col-span-2 space-y-4">
            <div class="by-skeleton by-sk-title"></div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              ${kartuGrid(8)}
            </div>
          </div>
          <div class="space-y-4">
            <div class="by-skeleton by-sk-side"></div>
            <div class="by-skeleton by-sk-side"></div>
            <div class="by-skeleton by-sk-side"></div>
          </div>
        </div>
      </div>
    `;
  };

  const layoutSaatIni = () => {
    if (document.body.classList.contains('admin-panel')) return 'admin';
    if (document.body.classList.contains('petugas-panel')) return 'petugas';
    if (document.body.classList.contains('by-auth-body')) return 'auth';
    if (document.body.classList.contains('site-publik')) return 'publik';
    return 'standalone';
  };

  const layoutTujuan = pathname => {
    if (pathname === '/admin' || pathname.startsWith('/admin/')) return 'admin';
    if (pathname === '/petugas' || pathname.startsWith('/petugas/')) return 'petugas';
    if (/^\/(masuk|daftar|lupa|pin|totp|email|password|tunggu-verifikasi)/.test(pathname)) return 'auth';
    if (pathname === '/barang-saya' || pathname.startsWith('/barang-saya/')) return 'standalone';
    return 'publik';
  };

  const judulPanelUntukRute = pathname => {
    const peta = {
      '/admin': 'Dashboard',
      '/admin/permintaan': 'Permintaan Masuk',
      '/admin/pengiriman': 'Riwayat Pengiriman',
      '/admin/barang': 'Verifikasi Barang',
      '/admin/barang/kelola': 'Kelola Barang',
      '/admin/barang/arsip': 'Arsip Barang',
      '/admin/penerima': 'Verifikasi Penerima',
      '/admin/peringatan': 'Peringatan Keamanan',
      '/admin/log': 'Log Aktivitas',
      '/admin/pengguna': 'Kelola Pengguna',
      '/admin/nik-demo': 'Data NIK',
      '/admin/kebutuhan': 'Kebutuhan Mendesak',
      '/admin/berita': 'Berita',
      '/admin/backup': 'Backup',
      '/admin/laporan': 'Laporan Masalah',
      '/petugas': 'Beranda Petugas',
      '/petugas/pengambilan': 'Pengambilan',
      '/petugas/pengiriman': 'Pengiriman',
      '/petugas/laporan': 'Laporan Ditugaskan',
      '/petugas/riwayat': 'Riwayat',
    };
    return peta[pathname] || null;
  };

  const cangkangLintasLayout = (tujuanLayout, pathname) => {
    if (tujuanLayout === 'publik') {
      return `
        <div data-by-skeleton-root class="min-h-screen flex flex-col">
          <div class="by-sk-shell-nav">
            <div class="max-w-6xl mx-auto flex items-center justify-between gap-4 px-4 py-3">
              <div class="flex items-center gap-2.5">
                <div class="by-skeleton w-10 h-10 rounded-full"></div>
                <div class="space-y-1.5">
                  <div class="by-skeleton h-4 w-24"></div>
                  <div class="by-skeleton h-3 w-32"></div>
                </div>
              </div>
              <div class="hidden lg:flex items-center gap-4">
                <div class="by-skeleton h-4 w-16"></div>
                <div class="by-skeleton h-4 w-20"></div>
                <div class="by-skeleton h-4 w-14"></div>
                <div class="by-skeleton h-4 w-24"></div>
              </div>
              <div class="flex items-center gap-2.5">
                <div class="by-skeleton w-9 h-9 rounded-full"></div>
                <div class="by-skeleton w-9 h-9 rounded-full"></div>
                <div class="by-skeleton w-20 h-8 rounded-full"></div>
              </div>
            </div>
          </div>
          <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
            ${skeletonUntukRute(pathname)}
          </main>
        </div>
      `;
    }

    if (tujuanLayout === 'admin' || tujuanLayout === 'petugas') {
      return `
        <div data-by-skeleton-root class="flex min-h-screen">
          <aside class="by-sk-shell-sidebar hidden md:flex flex-col gap-3">
            <div class="flex items-center gap-2.5 px-2 py-2 mb-2">
              <div class="by-skeleton w-10 h-10 rounded-full"></div>
              <div class="space-y-1.5 flex-1">
                <div class="by-skeleton h-4 w-24"></div>
                <div class="by-skeleton h-3 w-16"></div>
              </div>
            </div>
            ${Array.from({ length: 7 }, () => '<div class="by-skeleton h-9 w-full"></div>').join('')}
          </aside>
          <div class="flex-1 min-w-0">
            <header class="by-sk-shell-nav h-16 px-4 md:px-6 flex items-center justify-between">
              <div class="by-skeleton h-5 w-32"></div>
              <div class="flex items-center gap-2.5">
                <div class="by-skeleton w-9 h-9 rounded-full"></div>
                <div class="by-skeleton w-9 h-9 rounded-full"></div>
                <div class="by-skeleton w-20 h-8 rounded-full"></div>
              </div>
            </header>
            <main class="p-4 md:p-6">
              ${skeletonUntukRute(pathname)}
            </main>
          </div>
        </div>
      `;
    }

    if (tujuanLayout === 'auth') {
      return `
        <div data-by-skeleton-root class="min-h-screen flex items-center justify-center p-4">
          <div class="by-auth-card p-8 w-full max-w-sm space-y-4">
            <div class="by-skeleton by-sk-heading"></div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-input"></div>
            <div class="by-skeleton by-sk-input"></div>
          </div>
        </div>
      `;
    }

    return `
      <div data-by-skeleton-root class="p-6">
        ${skeletonUntukRute(pathname)}
      </div>
    `;
  };

  const cariWadahKonten = () => {
    if (document.body.classList.contains('site-publik')) {
      return document.querySelector('.site-publik > main');
    }
    if (document.body.classList.contains('admin-panel') || document.body.classList.contains('petugas-panel')) {
      return document.querySelector('main');
    }
    if (document.body.classList.contains('by-auth-body')) {
      return document.querySelector('.by-auth-card');
    }
    return document.querySelector('body > .max-w-3xl, body > form.max-w-2xl, body > form.max-w-xl, main');
  };

  const posisikanElemenPil = (rail, el, target, animasi = true) => {
    if (!rail || !el) return;
    if (!target || target.offsetWidth === 0) {
      el.style.opacity = '0';
      return;
    }
    if (!animasi || gerakDikurangi()) el.classList.add('tanpa-transisi');
    el.style.width = `${target.offsetWidth}px`;
    el.style.transform = `translateX(${target.offsetLeft}px)`;
    el.style.opacity = '1';
    if (!animasi || gerakDikurangi()) {
      void el.offsetWidth;
      el.classList.remove('tanpa-transisi');
    }
  };

  const pasangIndikatorNavbar = (akar = document, animasi = false) => {
    const rail = akar.querySelector('.by-nav-rail');
    if (!rail) return;

    const indikator = rail.querySelector('.by-nav-indikator');
    const hover = rail.querySelector('.by-nav-hover');
    const aktif = rail.querySelector('.by-nav-link.is-active');

    rail.classList.add('has-indikator', 'has-hover');
    posisikanElemenPil(rail, indikator, aktif, animasi);

    if (!rail.dataset.indikatorAktif) {
      rail.dataset.indikatorAktif = '1';
      rail.addEventListener('mouseover', e => {
        if (!(e.target instanceof Element)) return;
        const link = e.target.closest('.by-nav-link');
        if (!link || !rail.contains(link)) return;
        posisikanElemenPil(rail, hover, link, hover && hover.style.opacity === '1');
      });
      rail.addEventListener('mouseleave', () => {
        if (hover) hover.style.opacity = '0';
      });
    }
  };

  const perbaruiNavAktif = url => {
    if (document.body.classList.contains('site-publik')) {
      document.querySelectorAll('.site-publik > nav .by-nav-link, .site-publik > nav .by-mobile-pill, .by-bottom-nav .by-bottom-item').forEach(a => {
        const linkUrl = new URL(a.href, window.location.href);
        const cocok = linkUrl.pathname === '/'
          ? url.pathname === '/'
          : url.pathname === linkUrl.pathname || url.pathname.startsWith(linkUrl.pathname + '/');
        a.classList.toggle('is-active', cocok);
      });
      pasangIndikatorNavbar(document, true);
      const pillMobile = document.querySelector('.site-publik > nav .by-mobile-pill.is-active');
      pillMobile?.scrollIntoView({ behavior: gerakDikurangi() ? 'auto' : 'smooth', inline: 'center', block: 'nearest' });
    } else if (document.body.classList.contains('admin-panel')) {
      document.querySelectorAll('.panel-sidebar nav a[href]').forEach(a => {
        const linkUrl = new URL(a.href, window.location.href);
        const cocok = linkUrl.pathname === '/admin'
          ? url.pathname === '/admin'
          : url.pathname === linkUrl.pathname || url.pathname.startsWith(linkUrl.pathname + '/');
        a.classList.toggle('panel-nav-active', cocok);
        a.classList.toggle('panel-nav-inactive', !cocok);
      });
      const judul = judulPanelUntukRute(url.pathname);
      const h1 = document.querySelector('.panel-topbar h1');
      if (judul && h1) h1.textContent = judul;
    } else if (document.body.classList.contains('petugas-panel')) {
      document.querySelectorAll('.panel-sidebar nav a[href]').forEach(a => {
        const linkUrl = new URL(a.href, window.location.href);
        const cocok = linkUrl.pathname === '/petugas'
          ? url.pathname === '/petugas'
          : url.pathname === linkUrl.pathname || url.pathname.startsWith(linkUrl.pathname + '/');
        a.classList.toggle('panel-nav-active', cocok);
        a.classList.toggle('panel-nav-inactive', !cocok);
      });
      document.querySelectorAll('.panel-mobile-nav a[href]').forEach(a => {
        const linkUrl = new URL(a.href, window.location.href);
        const cocok = linkUrl.pathname === '/petugas'
          ? url.pathname === '/petugas'
          : url.pathname === linkUrl.pathname || url.pathname.startsWith(linkUrl.pathname + '/');
        a.classList.toggle('text-blue-700', cocok);
        a.classList.toggle('font-bold', cocok);
        a.classList.toggle('text-gray-500', !cocok);
      });
      const judul = judulPanelUntukRute(url.pathname);
      const h1 = document.querySelector('.panel-topbar h1');
      if (judul && h1) h1.textContent = judul;
    }
  };

  const tampilkanSkeleton = (url, simpanCadangan = false) => {
    const asal = layoutSaatIni();
    const tujuan = layoutTujuan(url.pathname);

    if (asal !== tujuan) {
      if (simpanCadangan && !document.body.querySelector('[data-by-skeleton-root]')) {
        cadanganKonten = {
          wadah: document.body,
          html: document.body.innerHTML,
          className: document.body.className,
        };
      }
      document.dispatchEvent(new CustomEvent('berbagiyuk:beforepagechange'));
      document.body.className = tujuan === 'publik'
        ? 'site-publik flex min-h-screen flex-col bg-gray-50 text-gray-800 font-sans'
        : tujuan === 'auth'
          ? 'by-auth-body min-h-screen font-sans text-gray-800'
          : 'bg-gray-50 font-sans text-gray-800';
      document.body.innerHTML = cangkangLintasLayout(tujuan, url.pathname);
      window.scrollTo(0, 0);
      return;
    }

    const wadah = cariWadahKonten();
    if (!wadah) return;

    if (simpanCadangan && !wadah.querySelector('[data-by-skeleton-root]')) {
      cadanganKonten = { wadah, html: wadah.innerHTML, className: null };
    }

    document.dispatchEvent(new CustomEvent('berbagiyuk:beforepagechange'));
    perbaruiNavAktif(url);

    if (document.body.classList.contains('by-auth-body')) {
      wadah.innerHTML = `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat halaman akun">
          <div class="by-skeleton by-sk-heading"></div>
          <div class="by-skeleton by-sk-input"></div>
          <div class="by-skeleton by-sk-input"></div>
          <div class="by-skeleton by-sk-input"></div>
        </div>
      `;
    } else {
      wadah.innerHTML = skeletonUntukRute(url.pathname);
    }

    window.scrollTo(0, 0);
  };

  const urlBisaFetch = url =>
    document.body.classList.contains('site-publik')
    && url.origin === window.location.origin
    && cocokSitusFetch(url.pathname);

  const urlUnduhan = url => (
    url.pathname === '/admin/pengiriman/ekspor'
    || url.pathname === '/admin/nik-demo/template'
    || /\/(dokumen|foto-verifikasi)$/.test(url.pathname)
    || /^\/(bukti|bukti-pengambilan|media)\//.test(url.pathname)
  );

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

    // Pertahankan tombol tema, notifikasi, pencarian, dan avatar agar transisinya mulus.
    const menuSaatIni = navLama.querySelector('#menuProfilWrap');
    const menuTujuan = navBaru.querySelector('#menuProfilWrap');
    const cariSaatIni = navLama.querySelector('[data-cari-nav]');
    const cariTujuan = navBaru.querySelector('[data-cari-nav]');
    const harusSembunyiCari = cariTujuan ? cariTujuan.classList.contains('is-hidden') : false;

    document.dispatchEvent(new CustomEvent('berbagiyuk:beforepagechange'));
    if (menuSaatIni && menuTujuan
      && menuSaatIni.dataset.sessionUser === menuTujuan.dataset.sessionUser
      && menuSaatIni.dataset.sessionRole === menuTujuan.dataset.sessionRole
      && menuSaatIni.dataset.sessionPin === menuTujuan.dataset.sessionPin) {
      menuTujuan.replaceWith(menuSaatIni);
    }
    if (cariSaatIni && cariTujuan) {
      cariTujuan.replaceWith(cariSaatIni);
    }

    navLama.replaceWith(navBaru);
    mainLama.replaceWith(mainBaru);
    if (cariSaatIni && cariTujuan) {
      window.requestAnimationFrame(() => {
        cariSaatIni.classList.toggle('is-hidden', harusSembunyiCari);
        if (harusSembunyiCari) cariSaatIni.classList.remove('is-open');
        cariSaatIni.setAttribute('aria-hidden', String(harusSembunyiCari));
        cariSaatIni.inert = harusSembunyiCari;
      });
    }
    document.title = dokumen.title || 'BerbagiYuk';
    pasangIndikatorNavbar(navBaru, false);

    if (simpanRiwayat) history.pushState({ navigasiPublik: true }, '', url.href);
    perbaruiNavAktif(url);
    window.scrollTo(0, 0);
    jalankanSkripHalaman(mainBaru);
    document.dispatchEvent(new CustomEvent('berbagiyuk:pagechange'));
    return true;
  };

  const bukaHalaman = async (url, simpanRiwayat = true) => {
    const idPermintaan = ++permintaanAktif;
    tampilkanSkeleton(url, false);
    try {
      const [response] = await Promise.all([
        fetch(url.href, {
          credentials: 'same-origin',
          headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        }),
        jeda(180),
      ]);
      if (!response.ok) throw new Error(`Navigasi gagal (${response.status}).`);

      const dokumen = new DOMParser().parseFromString(await response.text(), 'text/html');
      const urlTujuan = new URL(response.url);
      if (idPermintaan !== permintaanAktif) return;
      if (!urlBisaFetch(urlTujuan) || !tampilkanHalaman(dokumen, url, simpanRiwayat)) {
        window.location.assign(url.href);
      }
    } catch {
      if (idPermintaan === permintaanAktif) window.location.assign(url.href);
    }
  };

  const skeletonKontenTab = pathname => {
    if (pathname === '/admin/pengiriman') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat isi tab pengiriman">
          <div class="by-skeleton by-sk-filter"></div>
          ${tabelSkeleton(5)}
        </div>
      `;
    }
    if (pathname === '/admin/barang/kelola') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat daftar barang">
          ${kartuVerifikasi(2)}
        </div>
      `;
    }
    if (pathname === '/admin/pengguna') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat data pengguna">
          <div class="by-skeleton by-sk-filter"></div>
          ${tabelSkeleton(5)}
        </div>
      `;
    }
    if (pathname === '/petugas/riwayat') {
      return `
        <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat riwayat petugas">
          ${kartuBaris(4)}
        </div>
      `;
    }
    return `
      <div class="space-y-4" data-by-skeleton-root aria-busy="true" aria-label="Memuat tab">
        ${kartuBaris(3)}
      </div>
    `;
  };

  const cariAnchorTab = (root, rail) => {
    let node = rail;
    while (node && node.parentElement && node.parentElement !== root) {
      node = node.parentElement;
    }
    return node && node.parentElement === root ? node : null;
  };

  const gantiTabDalamHalaman = async (url, tabRail, simpanRiwayat = true) => {
    const mainLama = document.querySelector('main');
    const railId = tabRail.dataset.tabRail;
    const anchorLama = mainLama ? cariAnchorTab(mainLama, tabRail) : null;
    if (!mainLama || !anchorLama || !railId) {
      window.location.assign(url.href);
      return;
    }

    const idPermintaan = ++permintaanAktif;
    document.dispatchEvent(new CustomEvent('berbagiyuk:beforepagechange'));

    // Hapus sibling di bawah tab rail lalu tampilkan skeleton khusus isi tab
    while (anchorLama.nextSibling) anchorLama.nextSibling.remove();
    anchorLama.insertAdjacentHTML('afterend', skeletonKontenTab(url.pathname));

    try {
      const [response] = await Promise.all([
        fetch(url.href, {
          credentials: 'same-origin',
          headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        }),
        jeda(160),
      ]);
      if (!response.ok) throw new Error(`Gagal memuat tab (${response.status}).`);
      if (idPermintaan !== permintaanAktif) return;

      const dokumen = new DOMParser().parseFromString(await response.text(), 'text/html');
      const mainBaru = dokumen.querySelector('main');
      const railBaru = mainBaru?.querySelector(`[data-tab-rail="${railId}"]`);
      const anchorBaru = mainBaru && railBaru ? cariAnchorTab(mainBaru, railBaru) : null;
      if (!mainBaru || !railBaru || !anchorBaru) {
        window.location.assign(url.href);
        return;
      }

      // Sinkronkan kelas aktif pada rail yang hidup tanpa menghapus elemennya
      const linkLama = [...tabRail.querySelectorAll('.by-tab-link')];
      const linkBaru = [...railBaru.querySelectorAll('.by-tab-link')];
      linkLama.forEach((a, idx) => {
        const aktifBaru = linkBaru[idx]?.classList.contains('is-active') ?? false;
        a.classList.toggle('is-active', aktifBaru);
        if (linkBaru[idx]?.hasAttribute('aria-current')) {
          a.setAttribute('aria-current', linkBaru[idx].getAttribute('aria-current'));
        } else {
          a.removeAttribute('aria-current');
        }
      });

      // Hapus skeleton lalu masukkan isi tab baru
      while (anchorLama.nextSibling) anchorLama.nextSibling.remove();
      const frag = document.createDocumentFragment();
      const elemenBaru = [];
      let node = anchorBaru.nextSibling;
      while (node) {
        const next = node.nextSibling;
        if (node.nodeType === 1) elemenBaru.push(node);
        frag.appendChild(node);
        node = next;
      }
      anchorLama.parentElement.appendChild(frag);
      document.title = dokumen.title || document.title;
      try { sessionStorage.removeItem(`berbagiyuk:tab-prev:${railId}`); } catch (e) {}

      if (simpanRiwayat) history.pushState({ tabInPlace: true, railId }, '', url.href);
      elemenBaru.forEach(el => jalankanSkripHalaman(el));
      document.dispatchEvent(new CustomEvent('berbagiyuk:pagechange'));
    } catch {
      if (idPermintaan === permintaanAktif) window.location.assign(url.href);
    }
  };

  // Klik tautan internal di seluruh situs, panel admin, dan panel petugas
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const tautan = event.target.closest('a[href]');
    if (!tautan || tautan.target || tautan.hasAttribute('download')) return;

    const rawHref = tautan.getAttribute('href') || '';
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) return;

    const url = new URL(tautan.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    if (urlUnduhan(url)) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
    if (url.href === window.location.href) return;

    const tabRail = tautan.closest('[data-tab-rail]');
    if (tabRail && tautan.classList.contains('by-tab-link') && url.pathname === window.location.pathname) {
      event.preventDefault();
      gantiTabDalamHalaman(url, tabRail, true);
      return;
    }

    if (urlBisaFetch(url)) {
      event.preventDefault();
      bukaHalaman(url);
      return;
    }

    // Navigasi penuh (lintas layout / admin / petugas / donatur / auth): tampilkan skeleton sesuai tujuan
    tampilkanSkeleton(url, true);
  });

  // Form pencarian & filter GET menampilkan skeleton sesuai halaman tujuan
  document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.method || 'get').toLowerCase() !== 'get') return;

    const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    if (action.origin !== window.location.origin) return;

    const params = new URLSearchParams(new FormData(form));
    action.search = params.toString();

    if (urlBisaFetch(action)) {
      event.preventDefault();
      bukaHalaman(action);
      return;
    }

    tampilkanSkeleton(action, true);
  });

  window.addEventListener('popstate', () => {
    const url = new URL(window.location.href);
    const railAktif = document.querySelector('[data-tab-rail]');
    if (railAktif && history.state?.tabInPlace) {
      gantiTabDalamHalaman(url, railAktif, false);
      return;
    }
    if (urlBisaFetch(url)) bukaHalaman(url, false);
  });

  // Pulihkan isi halaman bila pengguna kembali lewat bfcache browser
  window.addEventListener('pageshow', event => {
    if (event.persisted && cadanganKonten && cadanganKonten.wadah.querySelector('[data-by-skeleton-root]')) {
      if (cadanganKonten.className !== null) document.body.className = cadanganKonten.className;
      cadanganKonten.wadah.innerHTML = cadanganKonten.html;
      cadanganKonten = null;
      pasangIndikatorNavbar(document, false);
    }
  });

  pasangIndikatorNavbar(document, false);
  window.addEventListener('resize', () => pasangIndikatorNavbar(document, false));
  document.fonts?.ready?.then(() => pasangIndikatorNavbar(document, false));
})();
