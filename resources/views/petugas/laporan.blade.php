@extends('petugas.layout')
@section('judul', 'Laporan Ditugaskan')
@section('isi')
  <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
    Laporan yang diteruskan admin muncul di sini. Pilih “Selesai” jika masalah sudah tuntas; status “Masih ditangani” akan tetap tampil sebagai “Diproses” bagi pelapor. Foto bukti wajib saat laporan ditandai selesai.
  </div>

  <div class="space-y-4">
    @forelse ($daftar as $laporan)
      @php $barang = $laporan->permintaan?->barang; @endphp
      <details class="laporan-accordion rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <summary class="laporan-accordion-summary flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4">
          <div class="min-w-0">
            <h2 class="font-bold">{{ $barang?->judul ?? 'Barang tidak tersedia' }}</h2>
            <p class="text-sm text-gray-500">{{ \App\Models\LaporanMasalah::labelKategori($laporan->kategori) }} · {{ $laporan->kode_tiket }}</p>
            <p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($laporan->pesan, 100) }}</p>
          </div>
          <div class="flex shrink-0 items-center gap-2">
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $laporan->status === 'selesai' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
              {{ $laporan->status === 'selesai' ? 'Selesai' : ($laporan->status === 'ditangani' ? 'Sedang ditangani' : 'Baru') }}
            </span>
            <x-ikon nama="panah-bawah" class="laporan-accordion-chevron h-4 w-4 text-gray-500" />
          </div>
        </summary>
        <div class="laporan-accordion-content border-t border-gray-100 p-4 dark:border-gray-700">
          <div class="grid gap-1 text-sm sm:grid-cols-2">
            <p><b>Pelapor:</b> {{ $laporan->pelapor?->name ?? 'Akun dihapus' }} ({{ $laporan->pelapor?->role ?? '—' }})</p>
            <p><b>Penerima:</b> {{ $laporan->permintaan?->penerima?->name ?? '—' }}</p>
          </div>
          <div class="mt-3 rounded-xl bg-gray-50 p-3 text-sm dark:bg-gray-900">
            <div class="mb-1 text-xs font-bold uppercase tracking-wide text-gray-500">Masalah yang dilaporkan</div>
            <p class="whitespace-pre-line">{{ $laporan->pesan }}</p>
            @include('partials.media-laporan-masalah', ['laporan' => $laporan])
          </div>
          @if ($laporan->tanggapan)
            <p class="mt-3 text-sm"><b>Tanggapan terakhir:</b> {{ $laporan->tanggapan }}</p>
          @endif
          @if ($laporan->status !== 'selesai')
            <form method="POST" action="/petugas/laporan/{{ $laporan->id }}/ubah" enctype="multipart/form-data" class="mt-3 space-y-2" data-memuat="Mengirim pembaruan...">
              @csrf
              <textarea name="tanggapan" required minlength="5" maxlength="1000" rows="2" class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900" placeholder="Ceritakan tindak lanjut yang sudah dilakukan"></textarea>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">Foto bukti (wajib saat laporan ditandai selesai, maks. 2 MB)
                <input type="file" name="foto_tindak_lanjut" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-xs">
                @error('foto_tindak_lanjut')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
              </label>
              <div class="flex flex-wrap items-center gap-2">
                <select name="status" required class="rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900">
                  <option value="" disabled @selected(old('status') === null)>Pilih status tindak lanjut</option>
                  <option value="ditangani" @selected(old('status') === 'ditangani')>Masih ditangani</option>
                  <option value="selesai" @selected(old('status') === 'selesai')>Selesai — masalah sudah tuntas</option>
                </select>
                <button class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Kirim pembaruan</button>
              </div>
            </form>
          @endif
        </div>
      </details>
    @empty
      <div class="rounded-2xl bg-white p-6 text-sm text-gray-500 shadow-sm">Belum ada laporan yang ditugaskan kepadamu.</div>
    @endforelse
    {{ $daftar->links() }}
  </div>
@endsection
