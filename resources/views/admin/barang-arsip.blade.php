@extends('admin.layout')
@section('judul', 'Arsip Barang')
@section('isi')
  @php
    $labelStatus = [
      'menunggu_ambil' => 'Menunggu dijemput',
      'tersedia' => 'Tersedia',
      'diproses' => 'Sedang disalurkan',
      'selesai' => 'Selesai disalurkan',
      'ditarik' => 'Ditarik',
    ];
  @endphp

  <p class="mb-5 max-w-3xl text-sm text-gray-600 dark:text-gray-300">Cari kembali donasi yang pernah masuk untuk memeriksa detail, status, dan foto barang.</p>

  <form method="GET" action="/admin/barang/arsip" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:grid-cols-2 lg:grid-cols-5">
    <input name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari barang atau nama donatur" class="min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900">
    <select name="status" class="min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900">
      <option value="">Semua status</option>
      @foreach ($labelStatus as $nilai => $label)
        <option value="{{ $nilai }}" @selected(($filter['status'] ?? '') === $nilai)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="kategori_id" class="min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900">
      <option value="">Semua kategori</option>
      @foreach ($kategori as $k)
        <option value="{{ $k->id }}" @selected((string) ($filter['kategori_id'] ?? '') === (string) $k->id)>{{ $k->nama }}</option>
      @endforeach
    </select>
    <label class="min-w-0 text-xs text-gray-500">Dari tanggal
      <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
    </label>
    <label class="min-w-0 text-xs text-gray-500">Sampai tanggal
      <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
    </label>
    <div class="admin-arsip-filter-actions flex gap-2">
      <button class="rounded-lg bg-green-800 px-5 py-2 text-sm font-semibold text-white hover:bg-green-900">Cari arsip</button>
      <a href="/admin/barang/arsip" class="rounded-lg border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Reset</a>
    </div>
  </form>

  <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm text-gray-500">{{ $barang->total() }} barang ditemukan</div>
    <a href="/admin/barang/arsip/ekspor?{{ http_build_query(request()->only('q', 'status', 'kategori_id', 'dari', 'sampai')) }}" class="inline-flex items-center gap-2 rounded-lg border border-green-700 px-4 py-2 text-sm font-semibold text-green-800 hover:bg-green-50 dark:text-green-300 dark:hover:bg-green-950/30">
      <x-ikon nama="unduh" class="h-4 w-4" /> Unduh CSV untuk Excel
    </a>
  </div>
  <div class="space-y-4">
    @forelse ($barang as $b)
      <article class="rounded-2xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:p-5">
        <div class="admin-arsip-grid gap-5">
          <div class="min-w-0 overflow-hidden">
            @include('partials.media-barang', ['barang' => $b])
          </div>
          <div class="min-w-0 space-y-2">
            <h2 class="break-words text-lg font-bold leading-snug">{{ $b->judul }}</h2>
            <p class="break-words text-sm text-gray-600 dark:text-gray-300">{{ $b->kategori?->nama ?? 'Tanpa kategori' }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif</p>
            <div class="flex flex-wrap gap-2 text-xs">
              <span class="rounded-full bg-gray-100 px-2.5 py-1 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $labelStatus[$b->status] ?? str_replace('_', ' ', ucfirst($b->status)) }}</span>
              <span class="rounded-full bg-blue-50 px-2.5 py-1 text-blue-800 dark:bg-blue-950/40 dark:text-blue-200">Verifikasi {{ ucfirst($b->verifikasi) }}</span>
            </div>
            <p class="break-words text-sm text-gray-600 dark:text-gray-300">Donatur: {{ $b->user?->name ?? 'Akun tidak tersedia' }}@if ($b->user?->email) · {{ $b->user->email }}@endif</p>
            <p class="text-xs text-gray-400">Masuk {{ $b->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</p>
            @if ($b->isMakanan())
              <p class="text-sm text-amber-800">Batas konsumsi: {{ $b->tanggal_kedaluwarsa?->format('d/m/Y') ?? 'Belum diisi' }}</p>
            @endif
            @if ($b->alasan_ditarik)
              <p class="break-words rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950/30 dark:text-red-200"><span class="font-semibold">Alasan ditarik:</span> {{ $b->alasan_ditarik }}</p>
            @elseif ($b->alasan_tolak)
              <p class="break-words rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><span class="font-semibold">Catatan:</span> {{ $b->alasan_tolak }}</p>
            @endif
          </div>
        </div>
      </article>
    @empty
      <p class="rounded-xl bg-white p-5 text-gray-500 dark:bg-gray-800">Tidak ada barang yang cocok dengan filter ini.</p>
    @endforelse
  </div>

  <div class="mt-5">{{ $barang->links() }}</div>
@endsection
