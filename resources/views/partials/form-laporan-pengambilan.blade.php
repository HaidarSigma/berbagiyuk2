@php
  $laporanAktif = $pengambilan->laporanMasalah->first(fn ($item) => (int) $item->pelapor_id === (int) auth()->id() && in_array($item->status, ['baru', 'ditangani'], true));
  $laporanTampil = $laporanAktif ?? $pengambilan->laporanMasalah->first(fn ($item) => (int) $item->pelapor_id === (int) auth()->id());
  $formKey = 'pengambilan-'.$pengambilan->id;
  $pulihkanLaporanIni = old('pengambilan_id') !== null && (string) old('pengambilan_id') === (string) $pengambilan->id;
  $statusLaporan = $laporanTampil?->status;
@endphp
@if ((string) session('bersihkan_draf_laporan') === $formKey)
  <span hidden data-hapus-draf-form="laporan-{{ auth()->id() }}-{{ $formKey }}"></span>
@endif
<div class="laporan-masalah-panel mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm">
  @if ($laporanTampil)
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="laporan-masalah-heading font-bold">{{ $statusLaporan === 'selesai' ? 'Laporan sudah ditindaklanjuti' : ($statusLaporan === 'ditangani' ? 'Laporan sedang ditangani' : 'Laporan diterima') }}</h3>
        <p class="text-xs">{{ \App\Models\LaporanMasalah::labelKategori($laporanTampil->kategori) }} · {{ $laporanTampil->kode_tiket }}</p>
      </div>
      <span class="rounded-full border border-current/20 px-3 py-1 text-xs font-bold">{{ $statusLaporan === 'selesai' ? 'Selesai' : ($statusLaporan === 'ditangani' ? 'Diproses' : 'Menunggu') }}</span>
    </div>
    @if ($laporanTampil->tanggapan)<p class="mt-2 whitespace-pre-line">{{ $laporanTampil->tanggapan }}</p>@endif
    @include('partials.media-laporan-masalah', ['laporan' => $laporanTampil])
    <details class="mt-2">
      <summary class="cursor-pointer text-xs font-semibold">Lihat rincian laporan</summary>
      <p class="mt-2 whitespace-pre-line">{{ $laporanTampil->pesan }}</p>
    </details>
    @if ($statusLaporan === 'selesai')
      <details class="mt-2"><summary class="cursor-pointer text-xs font-bold">Laporkan masalah lain</summary>
        @include('partials.isi-form-laporan-masalah', ['targetField' => 'pengambilan_id', 'targetId' => $pengambilan->id, 'formKey' => $formKey, 'kategoriForm' => \App\Models\LaporanMasalah::kategoriDonaturSesuaiKonteks('pengambilan')])
      </details>
    @endif
  @else
    <details @if ($pulihkanLaporanIni && $errors->hasAny(['foto', 'video', 'pesan', 'kategori'])) open @endif>
      <summary class="laporan-masalah-heading cursor-pointer font-semibold text-red-900">Laporkan masalah penjemputan</summary>
      <p class="mt-1 text-xs text-gray-600">Kirim laporan jika petugas belum menjemput barang atau ada kendala saat penjemputan.</p>
      @include('partials.isi-form-laporan-masalah', ['targetField' => 'pengambilan_id', 'targetId' => $pengambilan->id, 'formKey' => $formKey, 'kategoriForm' => \App\Models\LaporanMasalah::kategoriDonaturSesuaiKonteks('pengambilan')])
    </details>
  @endif
</div>
