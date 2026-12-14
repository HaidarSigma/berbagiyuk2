@extends('layouts.situs')
@section('judul', 'Cari Barang - BerbagiYuk')
@section('preload')
  @foreach ($barang->take(4) as $itemAwal)
    @if ($itemAwal->foto)
      <link rel="preload" as="image" href="{{ \App\Support\Gambar::url($itemAwal->foto) }}" fetchpriority="high">
    @endif
  @endforeach
@endsection
@section('isi')
  <section class="by-page-banner p-6 md:p-8 space-y-4">
    <div>
      <span class="by-hero-badge">Katalog BerbagiYuk</span>
      <h1 class="mt-3 text-2xl md:text-3xl font-extrabold tracking-tight text-gray-900">Cari Barang Gratis</h1>
      <p class="mt-1 text-sm text-gray-600 max-w-2xl">Temukan barang layak pakai yang siap disalurkan di area {{ config('wilayah.nama') }}.</p>
    </div>

    <form method="GET" action="/cari" class="by-surface-card p-3.5 grid md:grid-cols-5 gap-3">
      <input name="q" value="{{ request('q') }}" placeholder="Cari nama, deskripsi, atau area..." class="md:col-span-2 border rounded-lg px-3 py-2 text-sm">
      <select id="kategoriCari" name="kategori" class="border rounded-lg px-3 py-2 text-sm">
        <option value="">Semua kategori</option>
        @foreach ($kategori as $k)
          <option value="{{ $k->id }}" data-makanan="{{ $k->nama === 'Makanan & Minuman' ? '1' : '0' }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>
        @endforeach
      </select>
      <select id="kondisiCari" name="kondisi" class="border rounded-lg px-3 py-2 text-sm">
        <option value="">Semua kondisi</option>
        @foreach (['Baru', 'Layak Pakai', 'Perlu Perbaikan'] as $kd)
          <option value="{{ $kd }}" data-label-umum="{{ $kd }}" data-label-makanan="{{ ['Baru' => 'Kemasan utuh', 'Layak Pakai' => 'Layak konsumsi', 'Perlu Perbaikan' => 'Perlu Perbaikan'][$kd] }}" @selected(request('kondisi') == $kd)>{{ $kd }}</option>
        @endforeach
      </select>
      <button class="bg-green-800 text-white rounded-lg px-4 py-2 text-sm font-semibold hover:bg-green-900">Cari</button>
    </form>
  </section>

  <script nonce="{{ $cspNonce ?? '' }}">
    (() => {
      const kategori = document.getElementById('kategoriCari');
      const kondisi = document.getElementById('kondisiCari');
      if (!kategori || !kondisi) return;

      const perbaruiKondisi = () => {
        const makanan = kategori.selectedOptions[0]?.dataset.makanan === '1';
        kondisi.querySelectorAll('option[data-label-umum]').forEach(option => {
          const perluPerbaikan = option.value === 'Perlu Perbaikan';
          option.textContent = makanan ? option.dataset.labelMakanan : option.dataset.labelUmum;
          option.hidden = makanan && perluPerbaikan;
          option.disabled = makanan && perluPerbaikan;
        });
        if (makanan && kondisi.value === 'Perlu Perbaikan') kondisi.value = '';
      };

      kategori.addEventListener('change', perbaruiKondisi);
      perbaruiKondisi();
    })();
  </script>

  <p class="text-sm text-gray-500 mt-4">{{ $barang->total() }} barang ditemukan</p>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-3">
    @forelse ($barang as $b)
      @include('partials.kartu-barang', ['b' => $b])
    @empty
      <p class="col-span-full text-gray-500">Tidak ada barang yang cocok. Coba kata kunci atau filter lain.</p>
    @endforelse
  </div>

  <div class="mt-6">{{ $barang->links() }}</div>
@endsection
