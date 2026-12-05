<div class="baris-barang border rounded-xl p-4 space-y-3 bg-gray-50" data-form-barang>
  <div class="flex justify-between items-center">
    <div class="font-semibold text-sm">Barang <span class="no"></span></div>
    <button type="button" data-aksi="hapus" class="text-xs text-red-600">Hapus</button>
  </div>

  <input name="barang[{{ $i }}][judul]" value="{{ old("barang.$i.judul") }}" placeholder="Nama barang" class="w-full border rounded-lg px-3 py-2 text-sm bg-white" required>

  <label data-kebutuhan-item-wrap class="hidden text-xs font-semibold text-orange-900">Barang kebutuhan yang akan dibantu
    <select name="barang[{{ $i }}][kebutuhan_mendesak_item_id]" data-kebutuhan-item class="mt-1 w-full border border-orange-200 rounded-lg px-3 py-2 text-sm bg-white">
      <option value="">Pilih kebutuhan yang sesuai</option>
      @foreach ($kebutuhanAktif as $kampanye)
        @foreach ($kampanye->items as $itemKebutuhan)
          @php
            $terkumpul = (float) $itemKebutuhan->barangMasuk->sum(fn ($barang) => (float) $barang->jumlah);
            $sisa = max(0, (float) $itemKebutuhan->jumlah_target - $terkumpul);
            $formatSisa = rtrim(rtrim(number_format($sisa, 2, ',', '.'), '0'), ',');
          @endphp
          @if ($sisa > 0)
            <option value="{{ $itemKebutuhan->id }}" data-kampanye="{{ $kampanye->id }}" data-satuan="{{ $itemKebutuhan->satuan }}" @selected(old("barang.$i.kebutuhan_mendesak_item_id") == $itemKebutuhan->id)>
              {{ $kampanye->judul }} — {{ $itemKebutuhan->nama }} (sisa {{ $formatSisa }} {{ $itemKebutuhan->satuan }})
            </option>
          @endif
        @endforeach
      @endforeach
    </select>
  </label>

  <div class="grid grid-cols-2 gap-3">
    <select name="barang[{{ $i }}][kategori_id]" class="border rounded-lg px-3 py-2 text-sm bg-white" data-kategori-barang required>
      <option value="">Kategori</option>
      @foreach ($kategori as $k)
        <option value="{{ $k->id }}" data-makanan="{{ $k->nama === 'Makanan & Minuman' ? '1' : '0' }}" @selected(old("barang.$i.kategori_id") == $k->id)>{{ $k->nama }}</option>
      @endforeach
    </select>
    <select name="barang[{{ $i }}][kondisi]" class="border rounded-lg px-3 py-2 text-sm bg-white" data-kondisi-barang required>
      <option value="">Pilih kondisi</option>
      @foreach (['Baru', 'Layak Pakai', 'Perlu Perbaikan'] as $kd)
        <option value="{{ $kd }}" data-label-umum="{{ $kd }}" data-label-makanan="{{ ['Baru' => 'Kemasan utuh', 'Layak Pakai' => 'Layak konsumsi', 'Perlu Perbaikan' => 'Perlu Perbaikan'][$kd] }}" @selected(old("barang.$i.kondisi", 'Layak Pakai') == $kd)>{{ $kd }}</option>
      @endforeach
    </select>
  </div>
  <p data-peringatan-kategori class="hidden text-xs text-red-600" role="alert">Pilih kategori barang sebelum mengirim.</p>
  <p data-peringatan-kondisi class="hidden text-xs text-red-600" role="alert">Pilih kondisi barang sebelum mengirim.</p>

  <div class="grid grid-cols-2 gap-3">
    <label class="text-xs text-gray-600">Jumlah
      <input type="number" name="barang[{{ $i }}][jumlah]" value="{{ old("barang.$i.jumlah", '1') }}" min="0.01" max="99999999.99" step="0.01" class="w-full border rounded-lg px-3 py-2 mt-1 text-sm bg-white" required>
    </label>
    <label class="text-xs text-gray-600">Satuan
      <input name="barang[{{ $i }}][satuan]" value="{{ old("barang.$i.satuan", 'buah') }}" placeholder="paket, dus, kg, liter" maxlength="30" data-satuan-barang class="w-full border rounded-lg px-3 py-2 mt-1 text-sm bg-white" required>
    </label>
  </div>

  <div data-info-makanan class="hidden grid grid-cols-2 gap-3">
    <label class="text-xs text-gray-600">Tanggal kedaluwarsa / batas konsumsi
      <input type="date" name="barang[{{ $i }}][tanggal_kedaluwarsa]" value="{{ old("barang.$i.tanggal_kedaluwarsa") }}" min="{{ now()->toDateString() }}" data-info-makanan-input class="w-full border rounded-lg px-3 py-2 mt-1 text-sm bg-white">
    </label>
    <label class="text-xs text-gray-600">Cara penyimpanan
      <input name="barang[{{ $i }}][cara_penyimpanan]" value="{{ old("barang.$i.cara_penyimpanan") }}" placeholder="Contoh: suhu ruang, kulkas" data-info-makanan-input class="w-full border rounded-lg px-3 py-2 mt-1 text-sm bg-white" maxlength="200">
    </label>
  </div>

  <textarea name="barang[{{ $i }}][deskripsi]" rows="2" placeholder="Deskripsi (kondisi, ukuran, kekurangan jika ada)" class="w-full border rounded-lg px-3 py-2 text-sm bg-white" required>{{ old("barang.$i.deskripsi") }}</textarea>

  <div>
    <div class="text-xs font-semibold text-gray-700 mb-1">Foto barang <span class="font-normal text-gray-500">(wajib 3 foto, maks. 2 MB per foto)</span></div>
    <div class="grid grid-cols-3 gap-2">
      @foreach (['Tampak depan', 'Tampak samping / detail', 'Kondisi / kekurangan'] as $n => $petunjuk)
        <label class="slot-foto block border-2 border-dashed rounded-lg p-2 text-center bg-white">
          <img class="hidden w-full h-20 object-cover rounded mb-1" alt="">
          <span class="block text-[11px] text-gray-500">{{ $n + 1 }}. {{ $petunjuk }}</span>
          <input type="file" name="barang[{{ $i }}][foto][{{ $n }}]" accept="image/*" class="in-foto block w-full text-[11px] mt-1" required>
          <span data-draft-file-info class="hidden mt-1 text-left text-[10px] font-normal text-amber-700"></span>
          @error("barang.$i.foto.$n")<span class="mt-1 block text-left text-[10px] font-normal text-red-700">{{ $message }}</span>@enderror
        </label>
      @endforeach
    </div>
  </div>

  <div class="slot-video">
    <div class="text-xs font-semibold text-gray-700 mb-1">Video barang <span class="font-normal text-gray-500">(wajib 1 video, maks. 60 detik dan 20 MB)</span></div>
    <input type="file" name="barang[{{ $i }}][video]" accept="video/*" class="in-video w-full text-sm" required>
    <p data-draft-file-info class="hidden mt-1 text-[11px] text-amber-700"></p>
    @error("barang.$i.video")<p class="mt-1 text-[11px] text-red-700">{{ $message }}</p>@enderror
    <p class="info-video text-xs text-green-700 mt-1"></p>
    <p class="text-[11px] text-gray-500">Tunjukkan barang dari beberapa sisi. Untuk elektronik, perlihatkan barang menyala dan berfungsi.</p>
  </div>
</div>
