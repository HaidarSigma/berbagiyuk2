<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul') - Petugas BerbagiYuk</title>
  @include('partials.head-asset')
  <style>
    body.petugas-panel {
      background-color: #dce7f2;
      background-image:
        radial-gradient(circle at 82% 8%, rgba(96, 165, 250, .22), transparent 24rem),
        radial-gradient(circle at 18% 92%, rgba(56, 189, 248, .18), transparent 22rem),
        linear-gradient(135deg, #eff7ff 0%, #deedfb 55%, #cfe3f8 100%);
      background-attachment: fixed;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('css/petugas-theme.css') }}?v={{ @filemtime(public_path('css/petugas-theme.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/panel-dashboard.css') }}?v={{ @filemtime(public_path('css/panel-dashboard.css')) }}">
</head>
<body class="petugas-panel font-sans text-gray-800">

@php
  $menu = [['/petugas', 'rumah', 'Beranda'], ['/petugas/pengambilan', 'paket', 'Pengambilan'], ['/petugas/pengiriman', 'truk', 'Pengiriman'], ['/petugas/laporan', 'pesan', 'Laporan Masuk'], ['/petugas/riwayat', 'arsip', 'Riwayat']];
  $item = 'panel-nav-link flex items-center gap-3 w-full px-3 py-2 text-sm text-left';
@endphp

<div class="flex min-h-screen">

  <aside class="panel-sidebar hidden md:flex sticky top-0 h-screen w-60 shrink-0 flex-col overflow-y-auto overscroll-contain bg-blue-900 text-blue-100 p-4">
    <div class="flex items-center gap-2 px-3 py-3 mb-4">
      <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-12 w-12 shrink-0 object-contain">
      <div>
        <div class="text-xl font-extrabold text-white leading-tight">BerbagiYuk</div>
        <div class="text-xs text-blue-300">Panel Petugas</div>
      </div>
    </div>

    <nav class="space-y-1">
      @foreach ($menu as [$url, $ic, $nama])
        @php
          $aktif = $url === '/petugas'
            ? request()->is('petugas')
            : request()->is(trim($url, '/')) || request()->is(trim($url, '/').'/*');
        @endphp
        <a href="{{ $url }}" class="{{ $item }} {{ $aktif ? 'panel-nav-active' : 'panel-nav-inactive' }}">
          <x-ikon :nama="$ic" class="w-4 h-4" /><span>{{ $nama }}</span>
          @if (($badge[$url] ?? 0) > 0)
            <span class="ml-auto text-[11px] bg-red-500 text-white rounded-full px-2 py-0.5">{{ $badge[$url] }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    <div class="mt-auto space-y-1 border-t border-blue-800 pt-3">
      <a href="/?lihat=1" class="{{ $item }} petugas-nav-hover"><x-ikon nama="dunia" class="w-4 h-4" /><span>Lihat Situs</span></a>
      <a href="/pengaturan" class="{{ $item }} petugas-nav-hover"><x-ikon nama="pengaturan" class="w-4 h-4" /><span>Pengaturan</span></a>
      <form method="POST" action="/keluar">@csrf
        <button class="{{ $item }} hover:bg-red-600 hover:text-white"><x-ikon nama="keluar" class="w-4 h-4" /><span>Keluar</span></button>
      </form>
    </div>
  </aside>

  <div class="flex-1 min-w-0 pb-20 md:pb-0">
    <header class="panel-topbar sticky top-0 z-10 bg-white dark:bg-gray-800 dark:text-gray-100 border-b dark:border-gray-700 px-4 md:px-6 h-16 flex justify-between items-center">
      <h1 class="font-extrabold text-lg">@yield('judul')</h1>
      <div class="flex items-center gap-3 text-sm">
        @include('partials.tombol-tema')
        @include('partials.notifikasi-suara')
        @include('partials.notifikasi-link', [
          'ringkas' => true,
          'kelas' => 'relative inline-flex w-9 h-9 items-center justify-center rounded-full border border-gray-200 hover:bg-gray-50',
        ])
        @if (auth()->user()->foto_profil)
          <img src="{{ \App\Support\Gambar::url(auth()->user()->foto_profil) }}" class="w-8 h-8 rounded-full object-cover" alt="">
        @else
          <div class="w-8 h-8 rounded-full bg-blue-700 text-white flex items-center justify-center font-bold">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
        @endif
        <span class="hidden sm:block font-semibold">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
      </div>
    </header>

    <main class="relative p-4 md:p-6">
      @if (session('status'))
        <div class="mb-4 bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ session('status') }}</div>
      @endif
      @if ($errors->any())
        <div class="mb-4 flex items-start gap-2 bg-red-50 text-red-700 text-sm rounded-lg p-3" role="alert">
          <x-ikon nama="tutup" class="mt-0.5 h-4 w-4 shrink-0" />
          <div>@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        </div>
      @endif
      @yield('isi')
    </main>
  </div>
</div>

<nav class="panel-mobile-nav md:hidden fixed bottom-0 inset-x-0 z-30 bg-white dark:bg-gray-800 dark:text-gray-100 border-t grid grid-cols-5 text-center text-[11px]">
  @foreach ($menu as [$url, $ic, $nama])
    @php
      $aktif = $url === '/petugas'
        ? request()->is('petugas')
        : request()->is(trim($url, '/')) || request()->is(trim($url, '/').'/*');
    @endphp
    <a href="{{ $url }}" class="py-2 flex flex-col items-center gap-0.5 {{ $aktif ? 'text-blue-700 font-bold' : 'text-gray-500 dark:text-gray-400' }}">
      <x-ikon :nama="$ic" class="w-5 h-5" />
      <span>{{ $nama }}</span>
      @if (($badge[$url] ?? 0) > 0)
        <span class="ml-1 inline-block text-[9px] bg-red-500 text-white rounded-full px-1.5 py-0.5 align-top">{{ $badge[$url] }}</span>
      @endif
    </a>
  @endforeach
</nav>
@include('partials.toast')
@include('partials.sukses')
@include('partials.interaksi')
@include('partials.notifikasi-toast')
</body>
</html>
