@extends('petugas.layout')
@section('judul', 'Beranda Petugas')
@section('isi')
  <section class="panel-dashboard-intro flex flex-col gap-4 sm:flex-row sm:justify-between">
    <div>
      <p class="panel-dashboard-eyebrow">Ringkasan tugas</p>
      <h2 class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-gray-100">Halo, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h2>
      <p class="panel-dashboard-description mt-1 text-sm">Pantau pengambilan dari donatur dan pengiriman ke penerima.</p>
    </div>
    <div class="panel-dashboard-actions">
      <a href="/petugas/pengambilan" class="panel-primary-button">
        <x-ikon nama="paket" class="h-4 w-4" /> Cari tugas
      </a>
      <a href="/petugas/riwayat" class="panel-secondary-button">
        <x-ikon nama="arsip" class="h-4 w-4" /> Riwayat
      </a>
    </div>
  </section>

  @php
    $kartu = [
      ['Pengambilan tersedia', $ambilBaru, 'paket', 'bg-yellow-100 text-yellow-700', '/petugas/pengambilan'],
      ['Pengambilanku', $ambilSaya, 'keranjang', 'bg-orange-100 text-orange-700', '/petugas/pengambilan'],
      ['Pengiriman tersedia', $kirimBaru, 'daftar', 'bg-blue-100 text-blue-700', '/petugas/pengiriman'],
      ['Pengirimanku', $kirimSaya, 'truk', 'bg-indigo-100 text-indigo-700', '/petugas/pengiriman'],
      ['Diambil bulan ini', $ambilBulan, 'kalender', 'bg-green-100 text-green-700', '/petugas/riwayat'],
      ['Dikirim bulan ini', $kirimBulan, 'centang-lingkaran', 'bg-purple-100 text-purple-700', '/petugas/riwayat?tab=pengiriman'],
    ];
  @endphp

  <div class="panel-stats-grid">
    @foreach ($kartu as [$label, $angka, $ic, $warna, $url])
      <a href="{{ $url }}" class="panel-card panel-card-padding group rounded-2xl bg-white transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div data-count-up="{{ $angka }}" class="panel-stat-number">{{ number_format($angka) }}</div>
            <div class="panel-stat-label">{{ $label }}</div>
          </div>
          <div class="panel-stat-icon flex shrink-0 items-center justify-center rounded-xl {{ $warna }}"><x-ikon :nama="$ic" class="h-5 w-5" /></div>
        </div>
        <div class="panel-link-blue mt-4 flex items-center gap-1 text-xs">Buka daftar <span aria-hidden="true">→</span></div>
      </a>
    @endforeach
  </div>

  @php
    $maksTrenTugas = max(1, (int) $trenTugas->max(fn ($hari) => max($hari['pengambilan'], $hari['pengiriman'])));
  @endphp
  <section class="panel-card panel-card-padding mt-5 rounded-2xl bg-white">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 class="font-extrabold text-gray-900 dark:text-gray-100">Aktivitas selesai</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Pengambilan dan pengiriman yang diselesaikan selama {{ strtolower($periodeGrafik['label']) }}.</p>
      </div>
      <div class="panel-chart-controls">
        <form method="GET" action="/petugas" class="panel-period-form">
          <label class="sr-only" for="periode-petugas">Periode grafik</label>
          <select id="periode-petugas" name="periode" class="panel-period-select">
            @foreach ($pilihanPeriodeGrafik as $nilai => $label)
              <option value="{{ $nilai }}" @selected($periodeGrafik['key'] === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
          <button type="submit" class="panel-period-button">Terapkan</button>
        </form>
        <div class="flex flex-wrap gap-3 text-xs font-semibold text-gray-600 dark:text-gray-300">
          <span class="inline-flex items-center gap-1.5"><i class="panel-chart-legend-dot panel-chart-legend-pickup"></i> Pengambilan</span>
          <span class="inline-flex items-center gap-1.5"><i class="panel-chart-legend-dot panel-chart-legend-delivery"></i> Pengiriman</span>
        </div>
      </div>
    </div>
    <div class="panel-chart-scroll">
      <div class="panel-chart" role="img" aria-label="Grafik pengambilan dan pengiriman selesai {{ strtolower($periodeGrafik['label']) }}" style="--chart-min-width: {{ max($trenTugas->count() * 2, 14) }}rem; grid-template-columns: repeat({{ $trenTugas->count() }}, minmax(0, 1fr));">
        @foreach ($trenTugas as $hari)
          @php
            $tinggiAmbil = $hari['pengambilan'] > 0 ? max(8, (int) round($hari['pengambilan'] / $maksTrenTugas * 100)) : 2;
            $tinggiKirim = $hari['pengiriman'] > 0 ? max(8, (int) round($hari['pengiriman'] / $maksTrenTugas * 100)) : 2;
          @endphp
          <div class="panel-chart-column" aria-label="{{ $hari['label'] }}: {{ $hari['pengambilan'] }} pengambilan, {{ $hari['pengiriman'] }} pengiriman">
            <span class="panel-chart-value">{{ $hari['pengambilan'] + $hari['pengiriman'] }}</span>
            <div class="panel-chart-track">
              <div class="panel-chart-bars">
                <span class="panel-chart-bar panel-chart-bar-pickup" style="--bar-height: {{ $tinggiAmbil }}%"></span>
                <span class="panel-chart-bar panel-chart-bar-delivery" style="--bar-height: {{ $tinggiKirim }}%"></span>
              </div>
            </div>
            <span class="panel-chart-label">{{ $hari['label'] }}</span>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section class="panel-card panel-card-padding mt-5 rounded-2xl bg-white">
    <div class="mb-4">
      <h2 class="font-extrabold text-gray-900 dark:text-gray-100">Alur tugas</h2>
      <p class="text-sm text-gray-500 dark:text-gray-400">Pilih antrean yang ingin ditangani.</p>
    </div>
    <div class="grid gap-3 md:grid-cols-2">
      <a href="/petugas/pengambilan" class="panel-workflow-card panel-workflow-pickup">
        <span class="panel-workflow-icon-pickup flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-800 shadow-sm dark:bg-gray-800"><x-ikon nama="paket" class="h-5 w-5" /></span>
        <span>
          <span class="block font-bold text-gray-900 dark:text-gray-100">Pengambilan ke posko</span>
          <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">Ambil barang dari donatur, pindai label QR, lalu catat bukti pengambilan.</span>
        </span>
      </a>
      <a href="/petugas/pengiriman" class="panel-workflow-card panel-workflow-delivery">
        <span class="panel-workflow-icon-delivery flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-green-800 shadow-sm dark:bg-gray-800"><x-ikon nama="truk" class="h-5 w-5" /></span>
        <span>
          <span class="block font-bold text-gray-900 dark:text-gray-100">Pengiriman ke penerima</span>
          <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">Antar barang yang sudah disetujui dan konfirmasi serah terima dengan kode.</span>
        </span>
      </a>
    </div>
  </section>
@endsection
