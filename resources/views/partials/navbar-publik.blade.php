@php
  $urlBeranda = auth()->check() && in_array(auth()->user()->role, ['admin', 'petugas'], true) ? '/?lihat=1' : '/';
  $diBeranda = request()->is('/');
  $diCari = request()->is('cari*', 'barang/*');
  $diBerbagi = request()->is('berbagi*');
  $diBerita = request()->is('berita*');
  $diTentang = request()->is('tentang');
  $sembunyikanCari = $sembunyikanCari ?? request()->is('cari*', 'berita*', 'tentang');
  $adaKataKunci = filled(request('q'));
@endphp

<nav class="by-navbar sticky top-0 z-30">
  <div class="max-w-6xl mx-auto flex items-center justify-between gap-3 px-4 py-3">
    <a href="{{ $urlBeranda }}" class="flex shrink-0 items-center gap-2.5">
      <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="Logo BerbagiYuk" class="h-11 w-11 object-contain">
      <span>
        <span class="block text-xl font-extrabold text-green-800 leading-none tracking-tight">BerbagiYuk</span>
        <span class="block text-[11px] font-medium text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</span>
      </span>
    </a>

    <div class="by-nav-rail hidden lg:flex items-center text-sm whitespace-nowrap">
      <span class="by-nav-hover" aria-hidden="true"></span>
      <span class="by-nav-indikator" aria-hidden="true"></span>
      <a href="{{ $urlBeranda }}" class="by-nav-link {{ $diBeranda ? 'is-active' : '' }}">Beranda</a>
      <a href="/cari" class="by-nav-link {{ $diCari ? 'is-active' : '' }}">Cari Barang</a>
      @if (! auth()->check() || auth()->user()->role === 'donatur')
        <a href="/berbagi" class="by-nav-link {{ $diBerbagi ? 'is-active' : '' }}">Berbagi Barang</a>
      @endif
      <a href="/berita" class="by-nav-link {{ $diBerita ? 'is-active' : '' }}">Berita</a>
      <a href="/tentang" class="by-nav-link {{ $diTentang ? 'is-active' : '' }}">Tentang Kami</a>
    </div>

    <div class="flex items-center gap-2.5 shrink-0">
      <form action="/cari" method="GET"
            class="by-search-box hidden md:flex items-center {{ $adaKataKunci && ! $sembunyikanCari ? 'is-open' : '' }} {{ $sembunyikanCari ? 'is-hidden' : '' }}"
            aria-hidden="{{ $sembunyikanCari ? 'true' : 'false' }}"
            @if ($sembunyikanCari) inert @endif
            data-cari-nav>
        <button type="button" class="by-search-trigger" data-cari-tombol aria-label="Cari barang" aria-expanded="{{ $adaKataKunci && ! $sembunyikanCari ? 'true' : 'false' }}">
          <x-ikon nama="cari" class="w-4 h-4 shrink-0" />
        </button>
        <input type="text" name="q" value="{{ request('q') }}"
               placeholder="Cari barang, kategori..."
               data-cari-input
               data-placeholder-asli="Cari barang, kategori..."
               data-placeholder-animasi="Cari pakaian...|Cari buku...|Cari perlengkapan rumah..."
               class="by-search-input">
        <button type="button" class="by-search-tutup" data-cari-tutup aria-label="Tutup pencarian">
          <x-ikon nama="tutup" class="w-3.5 h-3.5" />
        </button>
      </form>

      @include('partials.menu-profil')
    </div>
  </div>

  <div class="by-mobile-nav">
    <a href="{{ $urlBeranda }}" class="by-mobile-pill {{ $diBeranda ? 'is-active' : '' }}">Beranda</a>
    <a href="/cari" class="by-mobile-pill {{ $diCari ? 'is-active' : '' }}">Cari Barang</a>
    @if (! auth()->check() || auth()->user()->role === 'donatur')
      <a href="/berbagi" class="by-mobile-pill {{ $diBerbagi ? 'is-active' : '' }}">Berbagi</a>
    @endif
    <a href="/kebutuhan" class="by-mobile-pill {{ request()->is('kebutuhan*') ? 'is-active' : '' }}">Mendesak</a>
    <a href="/berita" class="by-mobile-pill {{ $diBerita ? 'is-active' : '' }}">Berita</a>
    <a href="/tentang" class="by-mobile-pill {{ $diTentang ? 'is-active' : '' }}">Tentang</a>
  </div>
</nav>
