@php
  $ringkas = $ringkas ?? false;
  $kelasLencana = $ringkas
    ? 'absolute -right-1 -top-1 min-w-4 h-4 px-1 text-[10px]'
    : 'ml-auto px-2 py-0.5 text-[11px]';
@endphp
<a href="{{ route('notifikasi.index') }}"
   class="{{ $kelas ?? 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100' }}"
   data-notifikasi-poll
   data-url="{{ route('notifikasi.status') }}"
   data-jumlah="{{ $jumlahNotifikasi }}"
   data-pengguna="{{ auth()->id() }}"
   data-terbaru="{{ $notifikasiTerbaru?->id ?? '' }}"
   >
  <x-ikon nama="bel" class="w-4 h-4 text-gray-500" />
  @unless ($ringkas)
    <span>Notifikasi</span>
  @endunless
  <span data-notifikasi-badge class="{{ $kelasLencana }} inline-flex items-center justify-center rounded-full bg-red-500 font-semibold text-white {{ $jumlahNotifikasi > 0 ? '' : 'hidden' }}">{{ $jumlahNotifikasi }}</span>
</a>
