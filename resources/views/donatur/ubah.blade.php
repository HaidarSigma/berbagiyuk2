<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ubah Barang - BerbagiYuk</title>
  @include('partials.head-asset')
  <link rel="stylesheet" href="{{ asset("vendor/leaflet/leaflet.css") }}">
  <script src="{{ asset("vendor/leaflet/leaflet.js") }}"></script>
</head>
<body class="bg-gray-50 p-6">
  <form method="POST" action="/barang-saya/{{ $barang->id }}/ubah" enctype="multipart/form-data" data-pulihkan-form="ubah-{{ auth()->id() }}-{{ $barang->id }}" data-memuat="Menyimpan..." data-form-barang class="max-w-xl mx-auto bg-white rounded-2xl shadow-sm p-8 space-y-4">
    @csrf
    <div data-draft-status class="hidden rounded-lg border border-orange-200 bg-amber-50 p-3 text-xs text-amber-900" role="status"></div>
    <div class="flex justify-between items-center">
      <h1 class="text-2xl font-bold text-green-800">Ubah Barang</h1>
      <a href="/barang-saya" class="text-sm text-green-800">← Barang Saya</a>
    </div>

    @if ($barang->verifikasi === 'ditolak' && $barang->alasan_tolak)
      <div class="bg-red-50 text-red-700 text-sm rounded-lg p-3">
        <b>Ditolak admin:</b> {{ $barang->alasan_tolak }}<br>
        Perbaiki bagian yang dimaksud, lalu simpan untuk mengajukan ulang.
      </div>
    @endif

    @if ($errors->any())
      <div class="text-sm text-red-600">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    <input name="judul" value="{{ old('judul', $barang->judul) }}" placeholder="Nama barang" class="w-full border rounded-lg px-3 py-2" required>

    <div class="grid grid-cols-2 gap-3">
      <select name="kategori_id" class="border rounded-lg px-3 py-2" data-kategori-barang required>
        @foreach ($kategori as $k)
          <option value="{{ $k->id }}" data-makanan="{{ $k->nama === 'Makanan & Minuman' ? '1' : '0' }}" @selected(old('kategori_id', $barang->kategori_id) == $k->id)>{{ $k->nama }}</option>
        @endforeach
      </select>
      <select name="kondisi" class="border rounded-lg px-3 py-2" data-kondisi-barang required>
        <option value="">Pilih kondisi</option>
        @foreach (['Baru', 'Layak Pakai', 'Perlu Perbaikan'] as $kd)
          <option value="{{ $kd }}" data-label-umum="{{ $kd }}" data-label-makanan="{{ ['Baru' => 'Kemasan utuh', 'Layak Pakai' => 'Layak konsumsi', 'Perlu Perbaikan' => 'Perlu Perbaikan'][$kd] }}" @selected(old('kondisi', $barang->kondisi) == $kd)>{{ $kd }}</option>
        @endforeach
      </select>
    </div>

    <div class="grid grid-cols-2 gap-3">
      <label class="text-xs text-gray-600">Jumlah
        <input type="number" name="jumlah" value="{{ old('jumlah', $barang->jumlah ?? '1') }}" min="0.01" max="99999999.99" step="0.01" class="w-full border rounded-lg px-3 py-2 mt-1 text-sm" required>
      </label>
      <label class="text-xs text-gray-600">Satuan
        <input name="satuan" value="{{ $barang->kebutuhanMendesakItem?->satuan ?? old('satuan', $barang->satuan ?? 'buah') }}" placeholder="paket, dus, kg, liter" maxlength="30" class="w-full border rounded-lg px-3 py-2 mt-1 text-sm" @readonly($barang->kebutuhanMendesakItem) required>
      </label>
    </div>
    @if ($barang->kebutuhanMendesakItem)
      <p class="text-xs text-orange-800">Sumbangan ini untuk target kampanye “{{ $barang->kebutuhanMendesakItem->nama }}”; satuannya mengikuti target.</p>
    @endif

    <div data-info-makanan class="hidden grid grid-cols-2 gap-3">
      <label class="text-xs text-gray-600">Tanggal kedaluwarsa / batas konsumsi
        <input type="date" name="tanggal_kedaluwarsa" value="{{ old('tanggal_kedaluwarsa', optional($barang->tanggal_kedaluwarsa)->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" data-info-makanan-input class="w-full border rounded-lg px-3 py-2 mt-1 text-sm">
      </label>
      <label class="text-xs text-gray-600">Cara penyimpanan
        <input name="cara_penyimpanan" value="{{ old('cara_penyimpanan', $barang->cara_penyimpanan) }}" placeholder="Contoh: suhu ruang, kulkas" data-info-makanan-input class="w-full border rounded-lg px-3 py-2 mt-1 text-sm" maxlength="200">
      </label>
    </div>

    <textarea name="deskripsi" rows="3" placeholder="Deskripsi barang" class="w-full border rounded-lg px-3 py-2" required>{{ old('deskripsi', $barang->deskripsi) }}</textarea>

    <div class="space-y-4">
  <div>
    <div class="text-sm font-semibold">Foto barang</div>
    <div class="flex gap-2 mt-1">
      @forelse ($barang->fotos as $m)
        <img src="{{ \App\Support\Gambar::url($m->path) }}" class="w-20 h-20 object-cover rounded-lg border" alt="">
      @empty
        @if ($barang->foto)<img src="{{ \App\Support\Gambar::url($barang->foto) }}" class="w-20 h-20 object-cover rounded-lg border" alt="">@endif
      @endforelse
    </div>
    <p class="text-xs text-gray-500 mt-2">Untuk mengganti foto, pilih <b>ketiga</b> foto baru (wajib 3). Kosongkan semuanya kalau tidak ingin mengganti.</p>
    <div class="grid grid-cols-3 gap-2 mt-1">
      @foreach (['Tampak depan', 'Tampak samping / detail', 'Kondisi / kekurangan'] as $n => $petunjuk)
        <label class="slot-foto block border-2 border-dashed rounded-lg p-2 text-center bg-white">
          <img class="hidden w-full h-20 object-cover rounded mb-1" alt="">
          <span class="block text-[11px] text-gray-500">{{ $n + 1 }}. {{ $petunjuk }}</span>
          <input type="file" name="foto[{{ $n }}]" accept="image/*" class="in-foto block w-full text-[11px] mt-1">
          <span data-draft-file-info class="hidden mt-1 text-left text-[10px] font-normal text-amber-700"></span>
          @error("foto.$n")<span class="mt-1 block text-left text-[10px] font-normal text-red-700">{{ $message }}</span>@enderror
        </label>
      @endforeach
    </div>
  </div>

  <div class="slot-video">
    <div class="text-sm font-semibold">Video barang</div>
    @if ($barang->video)
      <video controls preload="metadata" class="w-full max-h-48 rounded-lg bg-black mt-1"><source src="/media/video/{{ $barang->video->id }}"></video>
      <p class="text-xs text-gray-500 mt-1">Pilih video baru di bawah hanya kalau ingin menggantinya.</p>
    @else
      <p class="text-xs text-yellow-700 bg-yellow-50 rounded p-2 mt-1">Barang ini belum punya video. Sebaiknya tambahkan satu.</p>
    @endif
    <input type="file" name="video" accept="video/*" class="in-video w-full text-sm mt-1">
    <p data-draft-file-info class="hidden mt-1 text-[11px] text-amber-700"></p>
    @error('video')<p class="mt-1 text-[11px] text-red-700">{{ $message }}</p>@enderror
    <p class="info-video text-xs text-green-700 mt-1"></p>
  </div>
</div>

    <div>
      <label for="area-lokasi" class="text-sm text-gray-600">Area (tampil di publik)</label>
      <div class="mt-1 flex gap-2">
        <input id="area-lokasi" name="lokasi" value="{{ old('lokasi', $barang->lokasi) }}" placeholder="Contoh: Boyolali, Penggung" class="min-w-0 flex-1 border rounded-lg px-3 py-2" required>
        <button type="button" data-cari-lokasi class="shrink-0 rounded-lg border border-green-700 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-50">Cari di peta</button>
      </div>
      <p data-status-lokasi class="text-xs text-gray-500" aria-live="polite">Isi area lalu pilih Cari di peta; setelah itu klik titik pengambilan yang tepat.</p>
    </div>

    <div>
      <p class="text-sm text-gray-600 mb-1">Klik peta untuk menandai titik pengambilan (hanya dilihat admin dan petugas)</p>
      <div id="map" class="h-64 rounded-lg z-0"></div>
      <input type="hidden" name="latitude" id="lat" value="{{ old('latitude', $barang->latitude) }}">
      <input type="hidden" name="longitude" id="lng" value="{{ old('longitude', $barang->longitude) }}">
    </div>

        <div>
      <p class="text-sm text-gray-600 mb-1">Boleh diambil oleh</p>
      <div class="grid grid-cols-2 gap-2 text-sm">
        @foreach (\App\Models\Barang::JENIS as $v => $l)
          <label class="flex items-center gap-2 border rounded-lg px-3 py-2">
            <input type="checkbox" name="syarat_penerima[]" value="{{ $v }}" @checked(in_array($v, old('syarat_penerima', $barang->syarat())))> {{ $l }}
          </label>
        @endforeach
      </div>
    </div>

    <button class="w-full bg-green-800 text-white rounded-lg py-2 font-semibold">Simpan &amp; Ajukan Ulang</button>
  </form>

  @include('partials.aturan-kategori-makanan')
  @include('partials.peta-pilih', ['lat0' => old('latitude', $barang->latitude), 'lng0' => old('longitude', $barang->longitude)])
  @include('donatur._media-js')
  @include('partials.notifikasi-link', ['ringkas' => true, 'kelas' => 'hidden'])
  @include('partials.notifikasi-toast')
@include('partials.interaksi')
</body>
</html>
