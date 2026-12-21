<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul') - Admin BerbagiYuk</title>
  @include('partials.head-asset')
  <style>
    body.admin-panel {
      background-color: #dceadf;
      background-image:
        radial-gradient(circle at 82% 8%, rgba(34, 197, 94, .28), transparent 24rem),
        radial-gradient(circle at 18% 92%, rgba(20, 184, 166, .22), transparent 22rem),
        linear-gradient(135deg, #eef7f0 0%, #dceadf 55%, #cedfd4 100%);
      background-attachment: fixed;
    }
    html.dark body.admin-panel {
      background-color: #111827;
      background-image:
        radial-gradient(circle at 82% 8%, rgba(34, 197, 94, .10), transparent 24rem),
        radial-gradient(circle at 18% 92%, rgba(20, 184, 166, .08), transparent 22rem),
        linear-gradient(135deg, #111827 0%, #0f1a2e 55%, #111827 100%);
      color: #e5e7eb;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('css/panel-dashboard.css') }}?v={{ @filemtime(public_path('css/panel-dashboard.css')) }}">
</head>
<body class="admin-panel font-sans text-gray-800">

@php
  $item = 'panel-nav-link flex items-center gap-3 w-full px-3 py-2 text-sm text-left';
  $menuAktif = function ($url) {
    $path = parse_url($url, PHP_URL_PATH) ?: $url;

    if ($path === '/admin') {
      return request()->is('admin');
    }

    // Halaman Verifikasi Barang harus cocok persis; halaman Kelola dan Arsip
    // berada di bawah /admin/barang tetapi merupakan menu yang berbeda.
    if ($path === '/admin/barang') {
      return request()->is('admin/barang');
    }

    return request()->is(trim($path, '/')) || request()->is(trim($path, '/').'/*');
  };
  $menu = [
    ['url' => '/admin', 'ikon' => 'grafik', 'nama' => 'Dashboard'],
    ['nama' => 'Donatur', 'ikon' => 'orang', 'anak' => [
      ['/admin/permintaan', 'surat', 'Permintaan Masuk'],
      ['/admin/pengiriman', 'truk', 'Riwayat Pengiriman'],
      ['/admin/barang/kelola', 'paket', 'Kelola Barang'],
      ['/admin/barang/arsip', 'arsip', 'Arsip Barang'],
    ]],
    ['nama' => 'Verifikasi', 'ikon' => 'centang-lingkaran', 'anak' => [
      ['/admin/barang', 'centang-lingkaran', 'Verifikasi Barang'],
      ['/admin/penerima', 'pengguna', 'Verifikasi Penerima'],
    ]],
    ['nama' => 'Keamanan', 'ikon' => 'perisai', 'badge' => '/admin/peringatan', 'anak' => [
      ['/admin/peringatan?bagian=peringatan', 'perisai', 'Daftar Peringatan', 'peringatan'],
      ['/admin/log', 'daftar', 'Log Aktivitas'],
    ]],
    ['url' => '/admin/pengguna', 'ikon' => 'orang', 'nama' => 'Kelola Pengguna'],
    ['url' => '/admin/nik-demo', 'ikon' => 'dokumen', 'nama' => 'Data NIK'],
    ['url' => '/admin/kebutuhan', 'ikon' => 'peringatan', 'nama' => 'Kebutuhan Mendesak'],
    ['url' => '/admin/berita', 'ikon' => 'berita', 'nama' => 'Berita'],
    ['url' => '/admin/backup', 'ikon' => 'simpan', 'nama' => 'Backup'],
  ];
@endphp

<div class="flex min-h-screen">

  {{-- Sidebar (laci geser di HP, tetap di samping di desktop) --}}
  <div id="adminSidebarBackdrop" class="admin-sidebar-backdrop md:hidden" aria-hidden="true"></div>
  <aside id="adminSidebar" class="panel-sidebar admin-sidebar-drawer md:flex sticky top-0 h-screen w-60 shrink-0 flex-col overflow-y-auto overscroll-contain bg-green-900 text-green-100 p-4">
    <div class="flex items-center gap-2 px-3 py-3 mb-4">
      <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-12 w-12 shrink-0 object-contain">
      <div>
        <div class="text-xl font-extrabold text-white leading-tight">BerbagiYuk</div>
        <div class="text-xs text-green-300">Panel Admin</div>
      </div>
    </div>

    <nav class="space-y-1">
      @foreach ($menu as $entry)
        @if (isset($entry['anak']))
          @php
            $grupAktif = collect($entry['anak'])->contains(fn ($anak) => $menuAktif($anak[0]));
            $jumlahBadgeGrup = isset($entry['badge']) ? ($badge[$entry['badge']] ?? 0) : 0;
          @endphp
          <details class="panel-nav-group" @if ($grupAktif) open @endif>
            <summary class="{{ $item }} panel-nav-group-summary {{ $grupAktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
              <x-ikon :nama="$entry['ikon']" class="w-4 h-4" />
              <span class="min-w-0 flex-1 truncate">{{ $entry['nama'] }}</span>
              @if ($jumlahBadgeGrup > 0)
                <span class="panel-nav-group-badge ml-2 inline-flex h-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[11px] text-white">{{ $jumlahBadgeGrup }}</span>
              @endif
              <x-ikon nama="panah-bawah" class="panel-menu-chevron {{ $jumlahBadgeGrup > 0 ? 'ml-2' : 'ml-auto' }} h-3.5 w-3.5 shrink-0" />
            </summary>
            <div class="panel-nav-submenu ml-3 mt-1 space-y-1 border-l pl-2">
              @foreach ($entry['anak'] as $anak)
                @php
                  $url = $anak[0];
                  $ic = $anak[1];
                  $nama = $anak[2];
                  $bagian = $anak[3] ?? null;
                  $badgeUrl = parse_url($url, PHP_URL_PATH);
                  $aktif = $menuAktif($url) && (! $bagian || request()->query('bagian') === $bagian);
                @endphp
                <a href="{{ $url }}" class="{{ $item }} {{ $aktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
                  <x-ikon :nama="$ic" class="h-4 w-4 shrink-0" /><span class="min-w-0 flex-1 truncate">{{ $nama }}</span>
                  @if (($badge[$badgeUrl] ?? 0) > 0)
                    <span class="ml-2 inline-flex h-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[11px] text-white">{{ $badge[$badgeUrl] }}</span>
                  @endif
                </a>
              @endforeach
            </div>
          </details>
        @else
          @php $aktif = $menuAktif($entry['url']); @endphp
          <a href="{{ $entry['url'] }}" class="{{ $item }} {{ $aktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
            <x-ikon :nama="$entry['ikon']" class="h-4 w-4 shrink-0" /><span class="min-w-0 flex-1 truncate">{{ $entry['nama'] }}</span>
            @if (($badge[$entry['url']] ?? 0) > 0)
              <span class="ml-2 inline-flex h-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[11px] text-white">{{ $badge[$entry['url']] }}</span>
            @endif
          </a>
        @endif
      @endforeach
    </nav>

    <div class="mt-auto space-y-1 border-t border-green-800 pt-3">
      @php $laporanAktif = $menuAktif('/admin/laporan'); @endphp
      <details class="panel-nav-group" @if ($laporanAktif) open @endif>
        <summary class="{{ $item }} panel-nav-group-summary {{ $laporanAktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
          <x-ikon nama="pesan" class="w-4 h-4" />
          <span>Customer Service</span>
          <x-ikon nama="panah-bawah" class="panel-menu-chevron ml-auto w-3.5 h-3.5" />
        </summary>
        <div class="panel-nav-submenu ml-3 mt-1 space-y-1 border-l pl-2">
          <a href="/admin/laporan" class="{{ $item }} {{ $laporanAktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
            <x-ikon nama="pesan" class="w-4 h-4" /><span>Laporan Masalah</span>
            @if (($badge['/admin/laporan'] ?? 0) > 0)
              <span class="ml-auto text-[11px] bg-red-500 text-white rounded-full px-2 py-0.5">{{ $badge['/admin/laporan'] }}</span>
            @endif
          </a>
        </div>
      </details>
      <a href="/?lihat=1" class="{{ $item }} hover:bg-green-800">
        <x-ikon nama="dunia" class="w-4 h-4" /><span>Lihat Situs</span>
      </a>
      <form method="POST" action="/keluar">@csrf
        <button class="{{ $item }} hover:bg-red-600 hover:text-white">
          <x-ikon nama="keluar" class="w-4 h-4" /><span>Keluar</span>
        </button>
      </form>
    </div>
  </aside>

  {{-- Konten --}}
  <div class="flex-1 min-w-0">
    <header class="panel-topbar sticky top-0 z-10 bg-white dark:bg-gray-800 dark:text-gray-100 border-b dark:border-gray-700 px-4 md:px-6 h-16 flex justify-between items-center gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <button type="button" id="adminSidebarToggle" aria-label="Buka menu admin" aria-controls="adminSidebar" aria-expanded="false"
                class="md:hidden inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
          <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="font-extrabold text-base sm:text-lg truncate">@yield('judul')</h1>
      </div>
      <div class="flex items-center gap-2 sm:gap-3 text-sm shrink-0">
        @include('partials.tombol-tema')
        @include('partials.notifikasi-suara')
        @include('partials.notifikasi-link', [
          'ringkas' => true,
          'kelas' => 'relative inline-flex w-9 h-9 items-center justify-center rounded-full border border-gray-200 hover:bg-gray-50',
        ])
        @if (auth()->user()->foto_profil)
          <img src="{{ \App\Support\Gambar::url(auth()->user()->foto_profil) }}" class="w-8 h-8 rounded-full object-cover" alt="Foto profil">
        @else
          <div class="w-8 h-8 rounded-full bg-green-800 text-white flex items-center justify-center font-bold">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
          </div>
        @endif
        <span class="hidden sm:block font-semibold">{{ auth()->user()->name }}</span>
      </div>
    </header>

    <main class="relative p-4 md:p-6">
      @if (session('status'))
        <div class="mb-4 bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ session('status') }}</div>
      @endif
@if (session('error'))
  <div class="mb-4 bg-red-50 text-red-800 text-sm rounded-lg p-3">{{ session('error') }}</div>
@endif
      @if (($peringatanBaru ?? 0) > 0 && ! request()->is('admin/peringatan'))
        <a href="/admin/peringatan?bagian=peringatan" class="mb-4 flex items-center gap-2 bg-red-600 text-white text-sm rounded-lg px-4 py-2 font-semibold hover:bg-red-700">
          <x-ikon nama="peringatan" class="w-4 h-4" />
          <span>{{ $peringatanBaru }} peringatan keamanan baru. Periksa sekarang →</span>
        </a>
      @endif
      @yield('isi')
    </main>
  </div>
</div>
@include('partials.toast')
@include('partials.interaksi')
@include('partials.notifikasi-toast')
<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const toggle = document.getElementById('adminSidebarToggle');
    if (!sidebar || !backdrop || !toggle) return;

    const setOpen = buka => {
      sidebar.classList.toggle('is-open', buka);
      backdrop.classList.toggle('is-open', buka);
      toggle.setAttribute('aria-expanded', String(buka));
      document.body.classList.toggle('overflow-hidden', buka && window.innerWidth < 768);
    };

    toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('is-open')));
    backdrop.addEventListener('click', () => setOpen(false));
    sidebar.addEventListener('click', e => { if (e.target.closest('a[href]')) setOpen(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
    document.addEventListener('berbagiyuk:pagechange', () => setOpen(false));
    window.addEventListener('resize', () => { if (window.innerWidth >= 768) setOpen(false); });
  })();
</script>
</body>
</html>
