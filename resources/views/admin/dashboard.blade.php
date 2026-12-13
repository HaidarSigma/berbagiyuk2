@extends('admin.layout')
@section('judul', 'Dashboard')
@section('isi')
  <section class="panel-dashboard-intro panel-dashboard-hero flex flex-col gap-4 sm:flex-row sm:justify-between">
    <div>
      <p class="panel-dashboard-eyebrow"><span class="panel-live-dot"></span> Ringkasan operasional</p>
      <h2 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-gray-100">Pantau aktivitas BerbagiYuk</h2>
      <p class="panel-dashboard-description mt-1 text-sm">Tinjau donasi, penerima, dan laporan yang membutuhkan tindak lanjut.</p>
    </div>
    <div class="panel-dashboard-actions">
      <a href="/admin/barang" class="panel-primary-button">
        <x-ikon nama="centang-lingkaran" class="h-4 w-4" />
        <span>Verifikasi Barang</span>
        @if ($menunggu > 0)<span class="panel-action-count">{{ $menunggu }}</span>@endif
      </a>
      <a href="/admin/penerima" class="panel-secondary-button">
        <x-ikon nama="pengguna" class="h-4 w-4" />
        <span>Verifikasi Penerima</span>
        @if ($penerimaMenunggu > 0)<span class="panel-action-count panel-action-count-light">{{ $penerimaMenunggu }}</span>@endif
      </a>
    </div>
  </section>

  @php
    $kartu = [
      ['Menunggu Verifikasi', $menunggu, 'jam', 'panel-tone-amber', '/admin/barang', 'Perlu ditinjau'],
      ['Barang Tersedia', $tersedia, 'paket', 'panel-tone-green', null, 'Sedang dibagikan'],
      ['Barang Ditolak', $ditolak, 'larang', 'panel-tone-red', null, 'Keputusan verifikasi'],
      ['Donatur', $donatur, 'hadiah', 'panel-tone-blue', '/admin/pengguna?role=donatur', 'Akun terdaftar'],
      ['Penerima', $penerima, 'pengguna', 'panel-tone-violet', '/admin/pengguna?role=penerima', 'Akun terdaftar'],
    ];
  @endphp

  <div class="panel-admin-stat-grid">
    @foreach ($kartu as [$label, $angka, $ic, $warna, $url, $catatan])
      @if ($url)<a href="{{ $url }}" class="panel-card panel-stat-card panel-stat-card-link {{ $warna }} panel-card-padding rounded-2xl bg-white">@else<div class="panel-card panel-stat-card {{ $warna }} panel-card-padding rounded-2xl bg-white">@endif
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div data-count-up="{{ $angka }}" class="panel-stat-number">{{ number_format($angka) }}</div>
            <div class="panel-stat-label">{{ $label }}</div>
          </div>
          <div class="panel-stat-icon flex shrink-0 items-center justify-center rounded-xl"><x-ikon :nama="$ic" class="h-5 w-5" /></div>
        </div>
        <div class="panel-stat-note">{{ $catatan }} @if ($url)<span aria-hidden="true">→</span>@endif</div>
      @if ($url)</a>@else</div>@endif
    @endforeach
  </div>

  @php $maksTrenBarang = max(1, (int) $trenBarang->max('jumlah')); @endphp
  <section class="panel-card panel-card-padding panel-dashboard-section mt-5 rounded-2xl bg-white">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
      <div>
        <p class="panel-section-kicker">Tren donasi</p>
        <h2 class="mt-1 font-extrabold text-gray-900 dark:text-gray-100">Barang masuk</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Jumlah barang yang didaftarkan selama {{ strtolower($periodeGrafik['label']) }}.</p>
      </div>
      <form method="GET" action="/admin" class="panel-period-form">
        <label class="sr-only" for="periode-admin">Periode grafik</label>
        <select id="periode-admin" name="periode" class="panel-period-select">
          @foreach ($pilihanPeriodeGrafik as $nilai => $label)
            <option value="{{ $nilai }}" @selected($periodeGrafik['key'] === $nilai)>{{ $label }}</option>
          @endforeach
        </select>
        <button type="submit" class="panel-period-button">Terapkan</button>
      </form>
    </div>
    @if ($trenBarang->sum('jumlah') > 0)
    <div class="panel-chart-scroll">
      <div class="panel-chart" role="img" aria-label="Grafik barang masuk {{ strtolower($periodeGrafik['label']) }}" style="--chart-min-width: {{ max($trenBarang->count() * 2, 14) }}rem; grid-template-columns: repeat({{ $trenBarang->count() }}, minmax(0, 1fr));">
        @foreach ($trenBarang as $hari)
          @php $tinggi = $hari['jumlah'] > 0 ? max(8, (int) round($hari['jumlah'] / $maksTrenBarang * 100)) : 2; @endphp
          <div class="panel-chart-column" aria-label="{{ $hari['label'] }}: {{ $hari['jumlah'] }} barang">
            <span class="panel-chart-value">{{ $hari['jumlah'] }}</span>
            <div class="panel-chart-track">
              <span class="panel-chart-bar" style="--bar-height: {{ $tinggi }}%"></span>
            </div>
            <span class="panel-chart-label">{{ $hari['label'] }}</span>
          </div>
        @endforeach
      </div>
    </div>
    @else
      <div class="panel-chart-empty"><span class="panel-chart-empty-icon"><x-ikon nama="paket" class="h-5 w-5" /></span><span>Belum ada barang masuk pada periode ini.</span></div>
    @endif
  </section>

  <div class="panel-admin-sections mt-5">
    <section class="panel-card panel-card-padding rounded-2xl bg-white">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
          <p class="panel-section-kicker">Butuh tindak lanjut</p>
          <h2 class="font-extrabold text-gray-900 dark:text-gray-100">Laporan masalah</h2>
          <p class="text-sm text-gray-500 dark:text-gray-400">{{ $laporanBaru }} laporan baru menunggu ditinjau.</p>
        </div>
        <a href="/admin/laporan" class="panel-text-link">Lihat semua →</a>
      </div>
      @forelse ($laporanTerbaru as $laporan)
        <a href="/admin/laporan" class="panel-list-row block rounded-xl border-t border-gray-100 px-2 py-3 text-sm dark:border-gray-700">
          <div class="flex flex-wrap justify-between gap-1">
            <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $laporan->permintaan?->barang?->judul ?? 'Barang tidak tersedia' }} · {{ \App\Models\LaporanMasalah::labelKategori($laporan->kategori) }}</span>
            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $laporan->status === 'baru' ? 'Baru' : 'Sedang ditangani' }} · {{ $laporan->created_at->locale('id')->diffForHumans() }}</span>
          </div>
          <p class="text-gray-600 dark:text-gray-300">{{ $laporan->pelapor?->name ?? 'Akun dihapus' }}: {{ \Illuminate\Support\Str::limit($laporan->pesan, 140) }}</p>
        </a>
      @empty
        <p class="panel-empty-message">Belum ada laporan yang perlu ditindaklanjuti.</p>
      @endforelse
    </section>

    <section class="panel-card panel-card-padding rounded-2xl bg-white">
      <div class="mb-3 flex items-center justify-between gap-2">
        <div><p class="panel-section-kicker">Antrean donasi · {{ $menunggu }}</p><h2 class="font-extrabold text-gray-900 dark:text-gray-100">Barang menunggu verifikasi</h2></div>
        <a href="/admin/barang" class="panel-text-link shrink-0">Lihat semua →</a>
      </div>
      @forelse ($terbaru as $b)
        <div class="flex flex-col justify-between gap-1 border-t border-gray-100 py-3 text-sm sm:flex-row sm:items-center dark:border-gray-700">
          <div class="min-w-0">
            <div class="font-semibold text-gray-800 dark:text-gray-100">{{ $b->judul }}</div>
            <div class="flex flex-wrap items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
              <span>{{ $b->kategori->nama }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif ·</span>
              <span class="inline-flex items-center gap-0.5"><x-ikon nama="lokasi" class="h-3.5 w-3.5 text-gray-400" /> {{ $b->lokasi }}</span>
              <span>· oleh {{ $b->user->name }}</span>
            </div>
            @if ($b->donasi?->kebutuhanMendesak)
              <div class="panel-campaign-label text-xs font-semibold">Kampanye: {{ $b->donasi->kebutuhanMendesak->judul }} — {{ $b->donasi->kebutuhanMendesak->lokasi }}</div>
            @endif
          </div>
          <span class="shrink-0 text-xs text-gray-400">{{ $b->created_at->locale('id')->diffForHumans() }}</span>
        </div>
      @empty
        <p class="panel-empty-message">Tidak ada barang yang menunggu.</p>
      @endforelse
    </section>
  </div>
@endsection
