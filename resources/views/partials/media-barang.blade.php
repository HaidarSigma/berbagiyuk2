@php
  $daftarFotoBarang = ($barang->fotos ?? collect())->values();
  $bolehHapusFoto = $bolehHapusFoto ?? false;
  $fotoBarang = $daftarFotoBarang->isNotEmpty()
    ? $daftarFotoBarang
    : collect($barang->foto ? [(object) ['id' => null, 'path' => $barang->foto]] : []);
@endphp
<div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
  <span class="inline-flex items-center gap-1"><x-ikon nama="gambar" class="h-3.5 w-3.5 text-gray-400" /> {{ $fotoBarang->count() }} foto</span>
  @foreach ($fotoBarang as $fotoBarangMedia)
    @if ($bolehHapusFoto)
      <span class="flex w-16 shrink-0 flex-col gap-1">
        <a target="_blank" rel="noopener" href="{{ \App\Support\Gambar::url($fotoBarangMedia->path) }}" aria-label="Lihat foto {{ $loop->iteration }} untuk {{ $barang->judul }}" class="block h-14 w-16 overflow-hidden rounded border border-gray-200 dark:border-gray-700">
          <img src="{{ \App\Support\Gambar::url($fotoBarangMedia->path) }}" alt="Foto {{ $loop->iteration }} {{ $barang->judul }}" loading="lazy" class="h-full w-full object-cover">
        </a>
        @if ($fotoBarangMedia->id && $fotoBarang->count() > 1)
          <form method="POST" action="{{ url('/admin/barang/'.$barang->id.'/foto/'.$fotoBarangMedia->id) }}" onsubmit="return confirm('Hapus foto ini dari donasi? Foto lainnya tetap tersimpan.')">
            @csrf
            @method('DELETE')
            <button type="submit" aria-label="Hapus foto {{ $loop->iteration }}" class="w-full rounded bg-red-50 px-1 py-0.5 text-[10px] font-semibold text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-400 dark:bg-red-950 dark:text-red-300 dark:hover:bg-red-900">
              Hapus foto
            </button>
          </form>
        @endif
      </span>
    @else
      <span class="block h-10 w-10 shrink-0">
        <a target="_blank" rel="noopener" href="{{ \App\Support\Gambar::url($fotoBarangMedia->path) }}" aria-label="Lihat foto {{ $loop->iteration }} untuk {{ $barang->judul }}" class="block h-full w-full overflow-hidden rounded border border-gray-200 dark:border-gray-700">
          <img src="{{ \App\Support\Gambar::url($fotoBarangMedia->path) }}" alt="Foto {{ $loop->iteration }} {{ $barang->judul }}" loading="lazy" class="h-full w-full object-cover">
        </a>
      </span>
    @endif
  @endforeach
  @if ($barang->video)
    <span class="inline-flex items-center gap-1">
      <x-ikon nama="video" class="h-3.5 w-3.5 text-gray-400" />
      Video
    </span>
    <details class="relative h-10 w-10 shrink-0" data-video-preview>
      <summary aria-label="Tampilkan video {{ $barang->judul }}" title="Tampilkan video" class="relative block h-10 w-10 cursor-pointer list-none overflow-hidden rounded border border-gray-200 bg-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 dark:border-gray-700">
        <span class="absolute inset-0 flex items-center justify-center bg-black/40">
          <svg aria-hidden="true" viewBox="0 0 24 24" class="h-6 w-6 text-white">
            <path fill="currentColor" d="M8 5v14l11-7z" />
          </svg>
        </span>
      </summary>
      <video controls preload="none" playsinline aria-label="Video {{ $barang->judul }}" class="absolute right-0 top-full z-30 mt-2 block rounded-lg border border-gray-200 bg-black shadow-xl dark:border-gray-700" style="width:min(18rem,calc(100vw - 2rem));max-width:calc(100vw - 2rem);aspect-ratio:16/9">
        <source src="/media/video/{{ $barang->video->id }}">
        Browser ini tidak mendukung pemutaran video.
      </video>
    </details>
  @endif
</div>
