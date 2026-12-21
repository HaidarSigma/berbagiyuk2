@extends('petugas.layout')
@section('judul', 'Riwayat')
@section('isi')
  <div class="mb-4">
    <nav aria-label="Filter riwayat petugas" data-tab-rail="petugas-riwayat" class="by-tab-rail">
      <span class="by-tab-hover" aria-hidden="true"></span>
      <span class="by-tab-indikator" aria-hidden="true"></span>
      <a href="/petugas/riwayat?tab=pengambilan" class="by-tab-link {{ $tab === 'pengambilan' ? 'is-active' : '' }}">Pengambilan</a>
      <a href="/petugas/riwayat?tab=pengiriman" class="by-tab-link {{ $tab === 'pengiriman' ? 'is-active' : '' }}">Pengiriman</a>
    </nav>
  </div>

  @if ($tab === 'pengambilan')
    @php
      $stat = [
        'tersedia' => ['Di posko', 'bg-yellow-100 text-yellow-800'],
        'diproses' => ['Menunggu diantar', 'bg-blue-100 text-blue-800'],
        'selesai'  => ['Sudah terkirim', 'bg-green-100 text-green-800'],
      ];
    @endphp
    @forelse ($data as $tanggal => $daftar)
      <div class="riwayat-masuk mb-7">
        <div class="mb-3 flex items-center justify-between gap-3">
          <h2 class="font-extrabold">{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y') }}</h2>
          <span class="text-xs text-gray-500">{{ $daftar->count() }} barang</span>
        </div>
        <div class="space-y-3">
          @foreach ($daftar as $p)
            @php $b = $p->barang; $s = $stat[$b->status] ?? ['-', 'bg-gray-100 text-gray-600']; @endphp
            <div class="riwayat-kartu grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-3 rounded-2xl border border-slate-100 bg-white p-4 text-sm shadow-sm sm:grid-cols-[5rem_minmax(0,1fr)_17rem] sm:gap-5 sm:p-5">
              @if ($b->foto)
                <img src="{{ \App\Support\Gambar::url($b->foto) }}" alt="Foto barang {{ $b->judul }} dari donatur" loading="lazy" class="h-16 w-16 rounded-lg border border-gray-200 bg-gray-50 object-cover sm:h-20 sm:w-20">
              @else
                <div class="flex h-16 w-16 items-center justify-center rounded-lg bg-slate-100 text-[10px] text-slate-400 sm:h-20 sm:w-20">Tanpa foto</div>
              @endif
              <div class="min-w-0 space-y-1.5 py-1">
                <div class="font-semibold">{{ $b->judul }}</div>
                <div class="text-xs text-gray-500">{{ $b->kategori->nama }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif · dari {{ $b->user->name }} ({{ $b->lokasi }}) · pukul {{ $p->diambil_at->format('H:i') }}</div>
              </div>
              <div class="col-span-2 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-1 sm:justify-end sm:gap-4 sm:border-0 sm:pt-0">
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-medium {{ $s[1] }}">{{ $s[0] }}</span>
                <a target="_blank" rel="noopener" href="/bukti-pengambilan/{{ $p->id }}" class="inline-flex shrink-0 items-center gap-3 rounded-xl border border-blue-100 bg-blue-50 p-2.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100"><img src="/bukti-pengambilan/{{ $p->id }}" alt="" loading="lazy" class="h-12 w-12 rounded-lg border border-blue-200 bg-white object-cover"><span class="inline-flex items-center gap-1.5"><x-ikon nama="kamera" class="h-4 w-4" /> Bukti pengambilan</span></a>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @empty
      <p class="text-gray-500">Belum ada barang yang diambil.</p>
    @endforelse
  @else
    <div class="space-y-3">
      @forelse ($data as $t)
        @php $b = $t->permintaan->barang; @endphp
        <div class="riwayat-kartu bg-white rounded-2xl shadow-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          @if ($b->foto)
            <img src="{{ \App\Support\Gambar::url($b->foto) }}" alt="Foto barang {{ $b->judul }} dari donatur" loading="lazy" class="h-16 w-16 rounded-lg border border-gray-200 object-cover">
          @endif
          <div>
            <div class="font-bold">{{ $b->judul }}</div>
            <div class="text-xs text-gray-500">{{ $b->kategori->nama }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif · untuk {{ $t->permintaan->penerima->name }} · selesai {{ $t->selesai_at->locale('id')->translatedFormat('d M Y, H:i') }}</div>
            @if ($t->catatan)<div class="text-xs text-gray-600 mt-1">Catatan: {{ $t->catatan }}</div>@endif
          </div>
          <div class="flex flex-wrap gap-2">
            @foreach ($t->fotoSerahSemua() as $indeksFoto => $pathFoto)
              <a target="_blank" rel="noopener" href="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" class="text-xs font-semibold text-blue-700"><img src="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" alt="Foto bukti serah terima {{ $b->judul }} nomor {{ $indeksFoto + 1 }}" loading="lazy" class="h-16 w-16 rounded-lg border border-blue-200 object-cover"><span class="mt-1 block">Bukti {{ $indeksFoto + 1 }}</span></a>
            @endforeach
          </div>
        </div>
      @empty
        <p class="text-gray-500">Belum ada pengantaran yang selesai.</p>
      @endforelse
    </div>
    <div class="mt-4">{{ $data->links() }}</div>
  @endif
@endsection
