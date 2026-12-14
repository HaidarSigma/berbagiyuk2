@extends('layouts.situs')
@section('judul', 'Berita - BerbagiYuk')
@section('isi')
  <div class="space-y-6">
    <section class="by-page-banner p-6 md:p-8">
      <span class="by-hero-badge">Kabar Komunitas</span>
      <h1 class="mt-3 text-3xl font-extrabold flex items-center gap-2.5 text-gray-900"><x-ikon nama="berita" class="w-7 h-7 text-green-800" /> Berita Terbaru</h1>
      <p class="text-gray-600 mt-1.5 text-sm md:text-base max-w-2xl">Informasi kegiatan penyaluran, kampanye darurat, dan kabar terbaru dari BerbagiYuk.</p>
    </section>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      @forelse ($daftar as $b)
        <a href="/berita/{{ $b->id }}" data-scroll-reveal style="--reveal-delay: {{ min($loop->index * 55, 220) }}ms" class="by-surface-card group overflow-hidden flex flex-col">
          <div class="h-44 bg-green-100 text-green-700 flex items-center justify-center overflow-hidden">
            @if ($b->foto)
              <img src="{{ \App\Support\Gambar::url($b->foto) }}" class="foto-kartu-animasi w-full h-full object-cover" alt="{{ $b->judul }}">
            @else
              <x-ikon nama="berita" class="w-14 h-14 group-hover:scale-110 transition" />
            @endif
          </div>
          <div class="p-5 space-y-2">
            <div class="text-xs text-gray-500">{{ $b->tanggal->locale('id')->translatedFormat('d F Y') }}</div>
            <h2 class="text-lg font-extrabold leading-snug line-clamp-2 group-hover:text-green-800 transition">{{ $b->judul }}</h2>
            <p class="text-sm text-gray-600 line-clamp-3">{{ $b->ringkasan }}</p>
            <span class="inline-block pt-1 text-sm font-semibold text-green-800">Baca selengkapnya →</span>
          </div>
        </a>
      @empty
        <p class="text-gray-500 col-span-full">Belum ada berita yang diterbitkan.</p>
      @endforelse
    </div>

    @if ($daftar->hasPages())
      <div>{{ $daftar->links() }}</div>
    @endif
  </div>
@endsection
