@php
  $ikon  = ['pakaian','buku','furnitur','rumah','sekolah','laptop','makanan','lainnya'];
  $warna = ['bg-green-100 text-green-700','bg-blue-100 text-blue-700','bg-orange-100 text-orange-700','bg-purple-100 text-purple-700','bg-rose-100 text-rose-700','bg-cyan-100 text-cyan-700','bg-red-100 text-red-700','bg-gray-100 text-gray-600'];
@endphp
<a href="/barang/{{ $b->id }}" data-scroll-reveal style="--reveal-delay: {{ min(($loop->index ?? 0) * 45, 225) }}ms" class="by-surface-card group flex flex-col overflow-hidden">
  <div class="foto-kartu-wadah h-36 relative flex items-center justify-center overflow-hidden {{ $warna[$b->kategori_id - 1] ?? 'bg-gray-100 text-gray-600' }}">
    <x-ikon :nama="$ikon[$b->kategori_id - 1] ?? 'paket'" class="relative z-0 w-11 h-11 group-hover:scale-110 transition" />
    @if ($b->foto)
      <img data-foto-kartu src="{{ \App\Support\Gambar::url($b->foto) }}" alt="Foto {{ $b->judul }}" loading="eager" decoding="async" @if (($loop->iteration ?? 99) <= 4) fetchpriority="high" @else fetchpriority="low" @endif class="foto-kartu-animasi absolute inset-0 z-10 w-full h-full object-cover">
    @endif
    <span class="by-item-badge-tersedia absolute bottom-2 left-2 z-20">Tersedia</span>
  </div>
  <div class="p-3.5 flex-1 flex flex-col justify-between gap-2">
    <div>
      <div class="text-sm font-bold leading-snug text-gray-900 line-clamp-2 group-hover:text-green-800 transition">{{ $b->judul }}</div>
      <div class="flex flex-wrap gap-1 mt-1.5">
        <span class="inline-block text-[11px] font-medium bg-green-50 text-green-800 px-2 py-0.5 rounded-md">{{ $b->labelKondisi() }}</span>
        @if ($b->donasi?->kebutuhanMendesak)
          <span class="inline-block text-[11px] font-medium bg-orange-50 text-orange-800 px-2 py-0.5 rounded-md">Kampanye</span>
        @endif
      </div>
    </div>
    <div class="pt-2 border-t border-gray-100 flex items-center justify-between gap-2 text-[11px] text-gray-500">
      <span class="inline-flex cursor-default items-center gap-1 truncate"><x-ikon nama="lokasi" class="w-3.5 h-3.5 text-gray-400 shrink-0" /> <span class="truncate">{{ $b->lokasi }}</span></span>
      <span class="shrink-0 text-gray-400">{{ $b->created_at->locale('id')->diffForHumans(null, true) }}</span>
    </div>
  </div>
</a>
