@extends('admin.layout')
@section('judul', 'Kelola Barang')
@section('isi')
  @if (session('status'))
    <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">{{ session('error') }}</div>
  @endif

  <div class="mb-5">
    <nav aria-label="Filter kelola barang" data-tab-rail="admin-barang-kelola" class="by-tab-rail">
      <span class="by-tab-hover" aria-hidden="true"></span>
      <span class="by-tab-indikator" aria-hidden="true"></span>
      <a href="/admin/barang/kelola" class="by-tab-link {{ $tab === 'aktif' ? 'is-active' : '' }}">Barang</a>
      <a href="/admin/barang/kelola?tab=ditarik" class="by-tab-link {{ $tab === 'ditarik' ? 'is-active' : '' }}">Riwayat ditarik</a>
    </nav>
  </div>

  <div class="space-y-4">
    @forelse ($barang as $b)
      <article class="rounded-2xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:p-5">
        <div class="admin-barang-grid items-start gap-5">
          <div class="min-w-0 overflow-hidden">
            @include('partials.media-barang', ['barang' => $b])
          </div>

          <div class="min-w-0 space-y-2">
            <h2 class="break-words text-lg font-bold leading-snug">{{ $b->judul }}</h2>
            <p class="break-words text-sm text-gray-600 dark:text-gray-300">{{ $b->kategori?->nama ?? 'Tanpa kategori' }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif</p>
            <div class="flex flex-wrap gap-2 text-xs">
              <span class="rounded-full bg-gray-100 px-2.5 py-1 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ str_replace('_', ' ', ucfirst($b->status)) }}</span>
              <span class="rounded-full bg-blue-50 px-2.5 py-1 text-blue-800 dark:bg-blue-950/40 dark:text-blue-200">{{ str_replace('_', ' ', ucfirst($b->verifikasi)) }}</span>
            </div>
            <p class="break-words text-sm text-gray-500">Donatur: {{ $b->user?->name ?? 'Akun tidak tersedia' }}</p>
            <p class="text-xs text-gray-400">Didaftarkan {{ $b->created_at?->locale('id')->diffForHumans() }}</p>
            @if ($b->isMakanan())
              <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm {{ $b->sudahKedaluwarsa() ? 'font-semibold text-red-700' : 'text-amber-800' }}">Batas konsumsi: {{ $b->tanggal_kedaluwarsa?->format('d/m/Y') ?? 'Belum diisi' }}</p>
            @endif
            @if ($tab === 'ditarik')
              <p class="break-words rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950/30 dark:text-red-200"><span class="font-semibold">Alasan penarikan:</span> {{ $b->alasan_ditarik ?: 'Alasan tidak tercatat.' }}</p>
            @endif
          </div>

          @if ($tab === 'aktif')
            <form method="POST" action="/admin/barang/{{ $b->id }}/tarik" class="min-w-0 space-y-2" onsubmit="return confirm('Tarik barang ini dan batalkan tugas atau permintaan yang masih berjalan?')">
              @csrf
              <label for="alasan-{{ $b->id }}" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Alasan penarikan</label>
              <textarea id="alasan-{{ $b->id }}" name="alasan_ditarik" rows="3" maxlength="500" required placeholder="Jelaskan alasan barang ditarik" class="block w-full resize-y rounded-lg border border-gray-300 px-3 py-2.5 text-sm leading-relaxed placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100 dark:border-gray-600 dark:bg-gray-900"></textarea>
              @error('alasan_ditarik') <p class="text-xs text-red-700">{{ $message }}</p> @enderror
              <button class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Tarik barang</button>
            </form>
          @endif
        </div>
      </article>
    @empty
      <p class="rounded-xl bg-white p-5 text-gray-500 dark:bg-gray-800">{{ $tab === 'aktif' ? 'Tidak ada barang yang masih berjalan.' : 'Belum ada barang yang ditarik.' }}</p>
    @endforelse
  </div>

  <div class="mt-5">{{ $barang->links() }}</div>
@endsection
