@extends('admin.layout')
@section('judul', 'Laporan Masalah')
@section('isi')
  <div class="space-y-4">
    @forelse ($daftar as $laporan)
      @php
        $statusLabel = ['baru' => 'Baru', 'ditangani' => 'Sedang ditangani', 'selesai' => 'Selesai'];
        $kategoriLabel = \App\Models\LaporanMasalah::labelKategori($laporan->kategori);
        $barang = $laporan->barangTerkait();
      @endphp
      <details class="laporan-accordion rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <summary class="laporan-accordion-summary flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <h2 class="font-bold">{{ $barang?->judul ?? 'Barang tidak tersedia' }} <span class="text-sm font-normal text-gray-500">· {{ $laporan->pengambilan_id ? 'Tugas penjemputan #'.$laporan->pengambilan_id : 'Permintaan #'.$laporan->permintaan_id }}</span></h2>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $laporan->kode_tiket }} · {{ $kategoriLabel }} · {{ $laporan->created_at->locale('id')->diffForHumans() }}</p>
            <p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($laporan->pesan, 100) }}</p>
          </div>
          <div class="flex shrink-0 items-center gap-2">
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">{{ $statusLabel[$laporan->status] ?? $laporan->status }}</span>
            <x-ikon nama="panah-bawah" class="laporan-accordion-chevron h-4 w-4 text-gray-500" />
          </div>
        </summary>
        <div class="laporan-accordion-content border-t border-gray-100 p-4 dark:border-gray-700">
          <div class="grid gap-3 text-sm sm:grid-cols-2">
            <p><span class="font-semibold">Pelapor:</span> {{ $laporan->pelapor?->name ?? 'Akun dihapus' }} ({{ $laporan->pelapor?->role ?? '—' }})</p>
            <p><span class="font-semibold">Penerima:</span> {{ $laporan->permintaan?->penerima?->name ?? '—' }}</p>
            <p><span class="font-semibold">Petugas:</span> {{ $laporan->petugasDitugaskan?->name ?? 'Belum ditugaskan' }}</p>
          </div>
          <p class="mt-3 whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900">{{ $laporan->pesan }}</p>
          @include('partials.media-laporan-masalah', ['laporan' => $laporan])
          @if ($laporan->tanggapan)
            <p class="mt-2 text-sm"><span class="font-semibold">Tanggapan terakhir:</span> {{ $laporan->tanggapan }}</p>
          @endif
          @if ($laporan->status !== 'selesai')
            <form method="POST" action="/admin/laporan/{{ $laporan->id }}/ubah" class="mt-3 grid gap-2 sm:grid-cols-[1fr_auto]" data-memuat="Menyimpan tindak lanjut...">
              @csrf
              <div class="space-y-2">
                <select name="petugas_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900">
                  <option value="">Tangani melalui admin</option>
                  @foreach ($petugas as $orang)
                    <option value="{{ $orang->id }}" @selected($laporan->ditugaskan_ke === $orang->id)>Teruskan ke {{ $orang->name }}</option>
                  @endforeach
                </select>
                <textarea name="tanggapan" required minlength="5" maxlength="1000" rows="2" class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900" placeholder="Tulis tanggapan untuk pelapor dan arahan tindak lanjut"></textarea>
              </div>
              <div class="flex flex-col gap-2">
                <select name="status" required class="rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900">
                  <option value="" disabled @selected(old('status') === null)>Pilih status tindak lanjut</option>
                  <option value="ditangani" @selected(old('status') === 'ditangani')>Sedang ditangani</option>
                  <option value="selesai" @selected(old('status') === 'selesai')>Selesai — masalah sudah tuntas</option>
                </select>
                <button class="rounded-lg bg-green-800 px-4 py-2 font-semibold text-white">Simpan tindak lanjut</button>
              </div>
            </form>
          @endif
        </div>
      </details>
    @empty
      <p class="rounded-xl bg-white p-5 text-sm text-gray-500 dark:bg-gray-800">Belum ada laporan masalah.</p>
    @endforelse
    <div>{{ $daftar->links() }}</div>
  </div>
@endsection
