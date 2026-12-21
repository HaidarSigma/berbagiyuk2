@php
  $laporanAktif = $permintaan->laporanMasalah->first(fn ($item) => $item->pelapor_id === auth()->id() && in_array($item->status, ['baru', 'ditangani'], true));
  $laporanTerakhir = $permintaan->laporanMasalah->first(fn ($item) => $item->pelapor_id === auth()->id());
  $laporanTampil = $laporanAktif ?? $laporanTerakhir;
  $pulihkanLaporanIni = (string) old('permintaan_id') === (string) $permintaan->id;
  $statusLaporan = $laporanTampil?->status;
  $judulStatus = match ($statusLaporan) {
    'baru' => 'Laporan diterima',
    'ditangani' => 'Laporan sedang ditangani',
    'selesai' => 'Laporan sudah ditindaklanjuti',
    default => null,
  };
  $keteranganStatus = match ($statusLaporan) {
    'baru' => 'Tim BerbagiYuk akan memeriksa laporan dan menghubungimu lewat halaman ini.',
    'ditangani' => 'Tim BerbagiYuk sedang menindaklanjuti masalah yang kamu sampaikan.',
    'selesai' => 'Tindak lanjut laporanmu sudah selesai. Terima kasih sudah memberi tahu kami.',
    default => null,
  };
@endphp
@if ((int) session('bersihkan_draf_laporan') === (int) $permintaan->id)
  <span hidden data-hapus-draf-form="laporan-{{ auth()->id() }}-{{ $permintaan->id }}"></span>
@endif
<div class="laporan-masalah-panel mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm">
  @if ($laporanTampil)
    <div class="laporan-status-header flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <span class="laporan-status-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full">
          @if ($statusLaporan === 'selesai')
            <x-ikon nama="centang-lingkaran" class="h-5 w-5" />
          @else
            <x-ikon nama="pesan" class="h-5 w-5" />
          @endif
        </span>
        <div>
          <div class="laporan-status-caption text-[10px] font-bold uppercase tracking-[.14em]">Pembaruan laporan</div>
          <h3 class="laporan-masalah-heading text-base font-extrabold">{{ $judulStatus }}</h3>
        </div>
      </div>
      <span class="rounded-full border border-current/15 px-3 py-1 text-xs font-bold tracking-wide">{{ $laporanTampil->kode_tiket }}</span>
      <span class="laporan-status-badge rounded-full px-3 py-1 text-xs font-bold">
        {{ $statusLaporan === 'baru' ? 'Menunggu' : ($statusLaporan === 'ditangani' ? 'Diproses' : 'Selesai') }}
      </span>
    </div>
    <p class="laporan-masalah-copy mt-2 leading-relaxed">{{ $keteranganStatus }}</p>

    @if ($laporanTampil->tanggapan)
      <div class="laporan-tanggapan mt-3 rounded-lg border p-3">
        <div class="flex flex-wrap items-center justify-between gap-1">
          <h4 class="laporan-tanggapan-judul text-xs font-bold">Tanggapan dari tim BerbagiYuk</h4>
          @if ($laporanTampil->ditangani_at)
            <span class="laporan-tanggapan-waktu text-[11px]">{{ $laporanTampil->ditangani_at->locale('id')->diffForHumans() }}</span>
          @endif
        </div>
        <p class="laporan-tanggapan-isi mt-1 whitespace-pre-line leading-relaxed">{{ $laporanTampil->tanggapan }}</p>
      </div>
    @endif

    @include('partials.media-laporan-masalah', ['laporan' => $laporanTampil])

    <details class="laporan-rincian mt-3">
      <summary class="cursor-pointer text-xs font-semibold">Lihat rincian laporanmu</summary>
      <div class="laporan-rincian-isi mt-2 rounded-lg p-3">
        <div class="text-[11px] font-semibold uppercase tracking-wide">{{ \App\Models\LaporanMasalah::labelKategori($laporanTampil->kategori) }}</div>
        <p class="mt-1 whitespace-pre-line">{{ $laporanTampil->pesan }}</p>
      </div>
    </details>

    @if ($statusLaporan === 'selesai')
      <details class="laporan-lain mt-3" @if ($pulihkanLaporanIni && $errors->hasAny(['foto', 'video', 'pesan', 'kategori'])) open @endif>
        <summary class="cursor-pointer text-xs font-bold">Laporkan masalah lain</summary>
        @include('partials.isi-form-laporan-masalah', ['permintaan' => $permintaan, 'kategoriForm' => auth()->user()->role === 'donatur' ? \App\Models\LaporanMasalah::kategoriDonaturSesuaiKonteks('permintaan') : \App\Models\LaporanMasalah::kategoriUntuk(auth()->user()->role)])
      </details>
    @endif
  @else
    <details @if ($pulihkanLaporanIni && $errors->hasAny(['foto', 'video', 'pesan', 'kategori'])) open @endif>
      <summary class="laporan-masalah-heading cursor-pointer font-semibold text-red-900">Laporkan masalah</summary>
      @include('partials.isi-form-laporan-masalah', ['permintaan' => $permintaan, 'kategoriForm' => auth()->user()->role === 'donatur' ? \App\Models\LaporanMasalah::kategoriDonaturSesuaiKonteks('permintaan') : \App\Models\LaporanMasalah::kategoriUntuk(auth()->user()->role)])
    </details>
  @endif
</div>
