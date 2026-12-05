@if ($laporan->foto_path || $laporan->video_path)
  <div class="mt-3 text-xs font-semibold text-gray-600 dark:text-gray-300">Lampiran laporan</div>
  <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
    @if ($laporan->foto_path)
      <div class="inline-flex items-center gap-2">
        <span class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 dark:text-gray-400"><x-ikon nama="gambar" class="h-3.5 w-3.5" /> Foto</span>
        <a href="/laporan-masalah/{{ $laporan->id }}/media/foto" target="_blank" rel="noopener" aria-label="Lihat foto laporan {{ $laporan->kode_tiket }}" title="Lihat foto laporan" class="block h-14 w-14 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
          <img src="/laporan-masalah/{{ $laporan->id }}/media/foto" alt="Foto bukti laporan {{ $laporan->kode_tiket }}" loading="lazy" class="h-full w-full bg-gray-100 object-cover dark:bg-gray-900">
        </a>
      </div>
    @endif
    @if ($laporan->video_path)
      <div class="inline-flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 dark:text-gray-400"><x-ikon nama="video" class="h-3.5 w-3.5" /> Video</span>
        <details class="relative h-14 w-14 shrink-0" data-video-preview>
          <summary aria-label="Tampilkan video laporan {{ $laporan->kode_tiket }}" title="Tampilkan video" class="relative block h-14 w-14 cursor-pointer list-none overflow-hidden rounded-lg border border-gray-200 bg-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-600 dark:border-gray-700">
            <span class="absolute inset-0 flex items-center justify-center bg-black/40">
              <svg aria-hidden="true" viewBox="0 0 24 24" class="h-6 w-6 text-white">
                <path fill="currentColor" d="M8 5v14l11-7z" />
              </svg>
            </span>
          </summary>
          <video controls preload="none" playsinline aria-label="Video laporan {{ $laporan->kode_tiket }}" class="absolute right-0 top-full z-30 mt-2 block rounded-lg border border-gray-200 bg-black shadow-xl dark:border-gray-700" style="width:min(18rem,calc(100vw - 2rem));max-width:calc(100vw - 2rem);aspect-ratio:16/9">
            <source src="/laporan-masalah/{{ $laporan->id }}/media/video">
            Browser ini tidak mendukung pemutaran video.
          </video>
        </details>
      </div>
    @endif
  </div>
@endif
@if ($laporan->foto_tindak_lanjut_path)
  <div class="mt-3 rounded-xl border border-green-200 bg-green-50 p-3">
    <div class="mb-2 text-xs font-semibold text-green-900">Foto bukti tindak lanjut petugas</div>
    <a href="/laporan-masalah/{{ $laporan->id }}/media/bukti-petugas" target="_blank" rel="noopener" aria-label="Lihat foto bukti tindak lanjut {{ $laporan->kode_tiket }}" class="inline-block h-14 w-14 overflow-hidden rounded-lg border border-green-200">
      <img src="/laporan-masalah/{{ $laporan->id }}/media/bukti-petugas" alt="Foto bukti tindak lanjut laporan {{ $laporan->kode_tiket }}" loading="lazy" class="h-full w-full object-cover">
    </a>
  </div>
@endif
