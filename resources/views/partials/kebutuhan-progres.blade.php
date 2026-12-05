<div class="rounded-xl border border-green-100 bg-green-50 p-3">
  <div class="text-xs font-semibold text-green-900">Progress kebutuhan</div>
  @forelse ($k->items as $item)
    @php
      $barangMasuk = $item->barangMasuk;
      $terkumpul = (float) $barangMasuk->where('verifikasi', 'disetujui')->sum(fn ($barang) => (float) $barang->jumlah);
      $menunggu = (float) $barangMasuk->where('verifikasi', 'menunggu')->sum(fn ($barang) => (float) $barang->jumlah);
      $target = (float) $item->jumlah_target;
      $persen = min(100, (int) floor($terkumpul / $target * 100));
      $formatJumlah = fn ($jumlah) => rtrim(rtrim(number_format($jumlah, 2, ',', '.'), '0'), ',');
    @endphp
    <div class="mt-2">
      <div class="flex items-start justify-between gap-3 text-xs">
        <span class="font-medium text-gray-800">{{ $item->nama }}</span>
        <span class="shrink-0 text-right text-gray-700">{{ $formatJumlah($terkumpul) }} / {{ $formatJumlah($target) }} {{ $item->satuan }}</span>
      </div>
      <div class="mt-1 h-2 overflow-hidden rounded-full bg-green-100" role="progressbar" aria-label="Progress {{ $item->nama }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persen }}">
        <div class="progress-kebutuhan-isi h-full rounded-full bg-green-600" style="width: {{ $persen }}%"></div>
      </div>
      @if ($terkumpul >= $target)
        <div class="mt-1 text-[11px] font-semibold text-green-800">Target terpenuhi</div>
      @elseif ($menunggu > 0)
        <div class="mt-1 text-[11px] text-yellow-700">{{ $formatJumlah($menunggu) }} {{ $item->satuan }} menunggu verifikasi (belum dihitung).</div>
      @endif
    </div>
  @empty
    <p class="mt-2 text-xs text-gray-500">Admin belum memasukkan daftar barang yang dibutuhkan.</p>
  @endforelse
  <p class="mt-2 text-[11px] text-gray-500">Progress hanya bertambah setelah barang disetujui admin.</p>
</div>
