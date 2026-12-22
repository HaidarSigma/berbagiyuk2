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

  @if ($pengajuanPemindahan->isNotEmpty())
    <section class="mb-5 space-y-3">
      <h2 class="text-lg font-bold">Pengajuan kebutuhan mendesak</h2>
      @foreach ($pengajuanPemindahan as $pengajuan)
        <article class="rounded-2xl border border-orange-200 bg-orange-50 p-4 dark:border-orange-900 dark:bg-orange-950/20">
          <div class="grid min-w-0 gap-4 lg:grid-cols-[170px_minmax(0,1fr)_260px] lg:items-start">
            <div class="min-w-0 overflow-hidden">@include('partials.media-barang', ['barang' => $pengajuan])</div>
            <div class="min-w-0">
              <h3 class="font-bold">{{ $pengajuan->judul }} · {{ $pengajuan->kategori?->nama }}</h3>
              <p class="text-sm">{{ $pengajuan->jumlahLabel() }} · Donatur: {{ $pengajuan->user?->name }}</p>
              <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">Tujuan: {{ $pengajuan->kebutuhanMendesakTujuan?->nama }} · {{ $pengajuan->kebutuhanMendesakTujuan?->kebutuhanMendesak?->judul }}</p>
              <p class="mt-1 text-xs font-semibold {{ $pengajuan->kebutuhan_mendesak_status === 'menunggu_persetujuan_donatur' ? 'text-amber-800' : 'text-blue-800' }}">
                {{ $pengajuan->kebutuhan_mendesak_status === 'menunggu_persetujuan_donatur' ? 'Menunggu persetujuan donatur' : 'Menunggu pemeriksaan admin' }}
              </p>
              @if ($pengajuan->kebutuhan_mendesak_status === 'menunggu_pemeriksaan_admin')
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ $pengajuan->kebutuhan_mendesak_diajukan_oleh === 'donatur' ? 'Donatur yang mengajukan.' : 'Donatur sudah menyetujui usulan.' }} Periksa kecocokan jenis barang, jumlah, satuan, dan kondisi sebelum menyetujui.</p>
              @else
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">Hubungi donatur melalui kontak yang tersedia jika perlu. Barang belum dipindahkan.</p>
              @endif
            </div>
            @if ($pengajuan->kebutuhan_mendesak_status === 'menunggu_pemeriksaan_admin')
              <div class="flex min-w-0 flex-col gap-2">
                <form method="POST" action="/admin/barang/{{ $pengajuan->id }}/tanggapi-kebutuhan-mendesak">@csrf<input type="hidden" name="keputusan" value="setujui"><button class="w-full rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white">Cocok, pindahkan barang</button></form>
                <form method="POST" action="/admin/barang/{{ $pengajuan->id }}/tanggapi-kebutuhan-mendesak" class="space-y-2">@csrf<input type="hidden" name="keputusan" value="tolak"><textarea name="catatan" required maxlength="500" rows="2" placeholder="Alasan jika barang tidak cocok" class="w-full rounded-lg border border-orange-200 px-3 py-2 text-sm dark:bg-gray-900"></textarea><button class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold">Tolak pengajuan</button></form>
              </div>
            @endif
          </div>
        </article>
      @endforeach
    </section>
  @endif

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
        @php
          $targetCocokSatuan = $targetKebutuhan->filter(fn ($target) => mb_strtolower(trim($target->satuan)) === mb_strtolower(trim((string) $b->satuan)));
          $permintaanAktif = $b->permintaan->contains(fn ($p) => in_array($p->status, ['menunggu', 'disetujui'], true));
        @endphp
        @if ($tab === 'aktif' && $b->verifikasi === 'disetujui' && in_array($b->status, ['menunggu_ambil', 'tersedia'], true) && ! $permintaanAktif && ! $b->kebutuhan_mendesak_item_id && ! $b->donasi?->kebutuhan_mendesak_id && in_array($b->kebutuhan_mendesak_status, [null, 'ditolak'], true) && $targetCocokSatuan->isNotEmpty())
          <details class="mt-4 rounded-xl border border-orange-200 bg-orange-50 p-3 dark:border-orange-900 dark:bg-orange-950/20">
            <summary class="cursor-pointer text-sm font-semibold text-orange-900 dark:text-orange-200">Usulkan ke kebutuhan mendesak</summary>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">Barang baru dipindahkan setelah donatur menyetujui dan admin memeriksa kecocokannya.</p>
            <form method="POST" action="/admin/barang/{{ $b->id }}/usulkan-kebutuhan-mendesak" class="mt-2 flex flex-wrap items-center gap-2">@csrf
              <select name="target_id" required class="min-w-56 flex-1 rounded-lg border border-orange-200 bg-white px-3 py-2 text-sm dark:bg-gray-900">
                <option value="">Pilih kebutuhan yang cocok</option>
                @foreach ($targetCocokSatuan as $target)
                  <option value="{{ $target->id }}">{{ $target->nama }} · {{ $target->satuan }} · {{ $target->kebutuhanMendesak?->judul }}</option>
                @endforeach
              </select>
              <button class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-semibold text-white">Minta persetujuan donatur</button>
            </form>
          </details>
        @endif
      </article>
    @empty
      <p class="rounded-xl bg-white p-5 text-gray-500 dark:bg-gray-800">{{ $tab === 'aktif' ? 'Tidak ada barang yang masih berjalan.' : 'Belum ada barang yang ditarik.' }}</p>
    @endforelse
  </div>

  <div class="mt-5">{{ $barang->links() }}</div>
@endsection
