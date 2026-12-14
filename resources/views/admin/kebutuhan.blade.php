@extends('admin.layout')
@section('judul', 'Kebutuhan Mendesak')
@section('isi')
  <style>
    .no-marker summary,
    .no-marker summary::-webkit-details-marker {
      list-style: none;
      display: list-item;
      list-style-type: none;
      -webkit-appearance: none;
    }
    .no-marker summary::marker {
      display: none;
      content: "";
    }
  </style>

  @if ($errors->any())
    <div class="mb-4 bg-red-50 text-red-700 text-sm rounded-lg p-3">@foreach (array_unique($errors->all()) as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif

  <details class="no-marker bg-white rounded-2xl shadow-sm mb-5 border border-gray-200 overflow-hidden">
    <summary class="cursor-pointer list-none flex w-full items-center justify-center px-5 py-3 font-semibold text-green-800 bg-green-50 hover:bg-green-100 transition">
      Tambah kebutuhan
    </summary>
    <form method="POST" action="/admin/kebutuhan" enctype="multipart/form-data" data-memuat="Menambahkan..." class="p-5 pt-2 grid md:grid-cols-2 gap-3 bg-white">
      @csrf
      <input name="judul" value="{{ old('judul') }}" placeholder="Nama kejadian (contoh: Banjir di Laweyan)" class="border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200" required>
      <input name="lokasi" value="{{ old('lokasi') }}" placeholder="Lokasi terdampak, contoh: Laweyan, Surakarta" class="border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200" required>
      <label class="md:col-span-2 text-xs font-semibold text-gray-600">Keterangan musibah (opsional)
        <textarea name="keterangan" maxlength="255" rows="2" placeholder="Ceritakan situasi atau kebutuhan khusus lainnya." class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200">{{ old('keterangan') }}</textarea>
      </label>
      <div class="md:col-span-2 space-y-2" data-daftar-kebutuhan>
        <div class="text-xs font-semibold text-gray-700">Daftar barang yang dibutuhkan dan targetnya</div>
        <div data-kebutuhan-items class="space-y-2">
          @foreach (old('items', [['nama' => '', 'jumlah_target' => '', 'satuan' => '']]) as $index => $itemData)
            @include('admin._form-kebutuhan-item', ['index' => $index, 'itemData' => $itemData])
          @endforeach
        </div>
        <template data-template-kebutuhan>@include('admin._form-kebutuhan-item', ['index' => '__INDEX__', 'itemData' => []])</template>
        <button type="button" data-tambah-kebutuhan class="rounded-lg border border-dashed border-green-700 px-3 py-2 text-xs font-semibold text-green-800 hover:bg-green-50">+ Tambah barang kebutuhan</button>
        <p class="text-xs text-gray-500">Kampanye otomatis terpenuhi saat target semua barang tercapai.</p>
      </div>
      <div class="md:col-span-2">
        <label class="text-xs text-gray-500">Foto (opsional, maks. 2 MB)</label>
        <input type="file" name="foto" accept="image/*" class="w-full text-sm mt-1 border border-gray-200 rounded-xl px-3 py-2 bg-white">
      </div>
      <button class="md:col-span-2 bg-green-800 text-white rounded-xl py-2.5 text-sm font-semibold hover:bg-green-900 transition">Tambahkan</button>
    </form>
  </details>

  <div class="space-y-3">
    @forelse ($daftar as $k)
      <div class="bg-white rounded-2xl shadow-sm p-4 flex gap-4 border border-gray-200">
        <div class="w-20 h-20 shrink-0 rounded-xl bg-green-100 text-green-700 overflow-hidden flex items-center justify-center">
          @if ($k->foto)<img src="{{ \App\Support\Gambar::url($k->foto) }}" class="w-full h-full object-cover" alt="">@else <x-ikon nama="paket" class="w-8 h-8" /> @endif
        </div>

        <div class="flex-1 min-w-0 space-y-2">
          <div class="flex flex-wrap items-center gap-2">
            <div class="font-bold text-gray-900">{{ $k->judul }}</div>
            <span class="text-[11px] px-2 py-0.5 rounded-full {{ $k->status === 'mendukung' ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-800' }}">{{ $k->status === 'mendukung' ? 'Mendesak' : 'Terpenuhi' }}</span>
          </div>
          @if ($k->keterangan)<p class="text-sm text-gray-600">{{ $k->keterangan }}</p>@endif
          @include('partials.kebutuhan-progres', ['k' => $k])
          <div class="flex items-center gap-1 text-xs text-gray-500"><x-ikon nama="lokasi" class="w-3.5 h-3.5 text-gray-400" /> <span>{{ $k->lokasi }} · {{ $k->created_at->locale('id')->diffForHumans() }}</span></div>

          <div class="flex flex-wrap gap-4 pt-1 text-sm">
            <span class="text-xs text-gray-500">Status otomatis berdasarkan target barang.</span>
            <form method="POST" action="/admin/kebutuhan/{{ $k->id }}/hapus" data-konfirmasi="Hapus kebutuhan ini?">@csrf
              <button class="text-red-600 hover:text-red-700">Hapus</button>
            </form>
          </div>

          <details class="no-marker pt-1">
            <summary class="text-xs text-green-800 cursor-pointer list-none hover:text-green-900">Ubah</summary>
            <form method="POST" action="/admin/kebutuhan/{{ $k->id }}/ubah" enctype="multipart/form-data" data-memuat="Menyimpan..." class="grid md:grid-cols-2 gap-2 mt-2">
              @csrf
              <input name="judul" value="{{ $k->judul }}" placeholder="Nama kejadian" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200" required>
              <input name="lokasi" value="{{ $k->lokasi }}" placeholder="Lokasi terdampak" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200" required>
              <label class="md:col-span-2 text-xs font-semibold text-gray-600">Keterangan musibah (opsional)
                <textarea name="keterangan" maxlength="255" rows="2" placeholder="Ceritakan situasi atau kebutuhan khusus lainnya." class="mt-1 w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-200">{{ $k->keterangan }}</textarea>
              </label>
              <div class="md:col-span-2 space-y-2" data-daftar-kebutuhan>
                <div class="text-xs font-semibold text-gray-700">Daftar barang yang dibutuhkan dan targetnya</div>
                <div data-kebutuhan-items class="space-y-2">
                  @foreach ($k->items as $index => $item)
                    @include('admin._form-kebutuhan-item', ['index' => $index, 'itemData' => $item->only(['id', 'nama', 'jumlah_target', 'satuan'])])
                  @endforeach
                </div>
                <template data-template-kebutuhan>@include('admin._form-kebutuhan-item', ['index' => '__INDEX__', 'itemData' => []])</template>
                <button type="button" data-tambah-kebutuhan class="rounded-lg border border-dashed border-green-700 px-3 py-2 text-xs font-semibold text-green-800 hover:bg-green-50">+ Tambah barang kebutuhan</button>
              </div>
              <input type="file" name="foto" accept="image/*" class="md:col-span-2 text-xs border border-gray-200 rounded-lg px-3 py-2 bg-white">
              <button class="md:col-span-2 bg-green-800 text-white rounded-lg py-1.5 text-sm font-semibold hover:bg-green-900 transition">Simpan perubahan</button>
            </form>
          </details>
        </div>
      </div>
    @empty
      <p class="text-gray-500">Belum ada kebutuhan. Tambahkan yang pertama.</p>
    @endforelse
  </div>
  <div class="mt-4">{{ $daftar->links() }}</div>
  <script nonce="{{ $cspNonce ?? '' }}">
    document.addEventListener('click', event => {
      const tambah = event.target.closest('[data-tambah-kebutuhan]');
      if (tambah) {
        const form = tambah.closest('[data-daftar-kebutuhan]');
        const daftar = form.querySelector('[data-kebutuhan-items]');
        const template = form.querySelector('[data-template-kebutuhan]');
        if (form.dataset.nextIndex === undefined) {
          const indices = [...daftar.querySelectorAll('input[name^="items["]')]
            .map(input => Number((input.name.match(/^items\[(\d+)\]/) || [])[1]))
            .filter(Number.isInteger);
          form.dataset.nextIndex = String(indices.length ? Math.max(...indices) + 1 : 0);
        }
        const index = Number(form.dataset.nextIndex);
        form.dataset.nextIndex = String(index + 1);
        daftar.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        return;
      }

      const hapus = event.target.closest('[data-hapus-kebutuhan]');
      if (hapus) {
        const daftar = hapus.closest('[data-kebutuhan-items]');
        if (daftar.children.length > 1) hapus.closest('[data-kebutuhan-row]').remove();
      }
    });
  </script>
@endsection