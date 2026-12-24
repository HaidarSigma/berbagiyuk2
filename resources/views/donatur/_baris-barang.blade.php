<div class="baris-barang by-item-panel space-y-4" data-form-barang>
  <div class="flex justify-between items-center pb-2.5 border-b border-gray-200 dark:border-gray-700">
    <div class="font-extrabold text-sm text-gray-900 dark:text-gray-100">Barang <span class="no"></span></div>
    <button type="button" data-aksi="hapus" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
  </div>

  <div class="by-item-grid">
    {{-- Kolom Kiri: Data Barang --}}
    <div class="by-fields-col">
      <div>
        <label class="by-field-label">Nama Barang <span class="text-red-600">*</span>
          <input name="barang[{{ $i }}][judul]" value="{{ old("barang.$i.judul") }}" placeholder="Contoh: Tas Ransel, Jaket, Buku Pelajaran" class="by-field-input" required>
        </label>
      </div>

      <label data-kebutuhan-item-wrap class="hidden by-field-label text-green-900 dark:text-green-300">Barang kebutuhan yang akan dibantu <span class="text-red-600">*</span>
        <select name="barang[{{ $i }}][kebutuhan_mendesak_item_id]" data-kebutuhan-item class="by-field-input border-green-200 dark:border-green-800">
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

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="by-field-label">Kategori <span class="text-red-600">*</span>
          <select name="barang[{{ $i }}][kategori_id]" class="by-field-input" data-kategori-barang required>
            <option value="">Pilih kategori</option>
            @foreach ($kategori as $k)
              <option value="{{ $k->id }}" data-makanan="{{ $k->nama === 'Makanan & Minuman' ? '1' : '0' }}" @selected(old("barang.$i.kategori_id") == $k->id)>{{ $k->nama }}</option>
            @endforeach
          </select>
        </label>
        <label class="by-field-label">Kondisi Barang <span class="text-red-600">*</span>
          <select name="barang[{{ $i }}][kondisi]" class="by-field-input" data-kondisi-barang required>
            <option value="">Pilih kondisi</option>
            @foreach (['Baru', 'Layak Pakai', 'Perlu Perbaikan'] as $kd)
              <option value="{{ $kd }}" data-label-umum="{{ $kd }}" data-label-makanan="{{ ['Baru' => 'Kemasan utuh', 'Layak Pakai' => 'Layak konsumsi', 'Perlu Perbaikan' => 'Perlu Perbaikan'][$kd] }}" @selected(old("barang.$i.kondisi", 'Layak Pakai') == $kd)>{{ $kd }}</option>
            @endforeach
          </select>
        </label>
      </div>
      <p data-peringatan-kategori class="hidden text-xs text-red-600" role="alert">Pilih kategori barang sebelum mengirim.</p>
      <p data-peringatan-kondisi class="hidden text-xs text-red-600" role="alert">Pilih kondisi barang sebelum mengirim.</p>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <span class="by-field-label">Jumlah <span class="text-red-600">*</span></span>
          <div class="by-qty-stepper">
            <button type="button" data-qty-dec aria-label="Kurangi jumlah">−</button>
            <input type="number" name="barang[{{ $i }}][jumlah]" value="{{ old("barang.$i.jumlah", '1') }}" min="0.01" max="99999999.99" step="0.01" required>
            <button type="button" data-qty-inc aria-label="Tambah jumlah">+</button>
          </div>
        </div>
        <label class="by-field-label">Satuan <span class="text-red-600">*</span>
          <input name="barang[{{ $i }}][satuan]" value="{{ old("barang.$i.satuan", 'buah') }}" placeholder="paket, dus, kg, liter" maxlength="30" data-satuan-barang class="by-field-input" required>
        </label>
      </div>

      <div data-info-makanan class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="by-field-label">Tanggal kedaluwarsa / batas konsumsi
          <input type="date" name="barang[{{ $i }}][tanggal_kedaluwarsa]" value="{{ old("barang.$i.tanggal_kedaluwarsa") }}" min="{{ now()->toDateString() }}" data-info-makanan-input class="by-field-input">
        </label>
        <label class="by-field-label">Cara penyimpanan
          <input name="barang[{{ $i }}][cara_penyimpanan]" value="{{ old("barang.$i.cara_penyimpanan") }}" placeholder="Contoh: suhu ruang, kulkas" data-info-makanan-input class="by-field-input" maxlength="200">
        </label>
      </div>

      <label class="by-field-label">Deskripsi Barang <span class="text-red-600">*</span>
        <textarea name="barang[{{ $i }}][deskripsi]" rows="3" placeholder="Jelaskan detail barang, misalnya: warna, ukuran, kondisi, atau kekurangan jika ada..." class="by-field-input" required>{{ old("barang.$i.deskripsi") }}</textarea>
      </label>
    </div>

    {{-- Kolom Kanan: Upload Foto & Video --}}
    <div class="by-media-box">
      <div class="flex items-center gap-2 text-sm font-extrabold text-gray-800 dark:text-gray-100">
        <x-ikon nama="kamera" class="w-4 h-4 text-green-700" />
        <span>Upload Foto &amp; Video</span>
      </div>

      <div class="by-media-section">
        <div class="text-xs font-semibold text-gray-600 dark:text-gray-300">
          Foto barang <span class="font-normal text-gray-500">(wajib 3 foto, maks. 2 MB)</span>
        </div>
        <div class="by-upload-grid">
          @foreach (['Tampak depan', 'Samping / detail', 'Kondisi / minus'] as $n => $petunjuk)
            <div class="slot-foto by-upload-slot">
              <img class="slot-preview hidden" data-slot-zoom alt="Pratinjau {{ $petunjuk }}" title="Klik untuk memperbesar foto">
              <button type="button" class="slot-clear hidden" data-slot-clear aria-label="Hapus foto {{ $n + 1 }}">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
              </button>
              <div class="slot-placeholder">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5 text-green-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span class="text-[11px] leading-tight text-gray-500">{{ $petunjuk }}</span>
              </div>
              <input type="file" name="barang[{{ $i }}][foto][{{ $n }}]" accept="image/*" class="in-foto" aria-label="Foto {{ $petunjuk }}" required>
              <span data-draft-file-info class="hidden relative z-10 mt-1 text-[10px] font-normal text-amber-700"></span>
            </div>
          @endforeach
        </div>
        @for ($n = 0; $n < 3; $n++)
          @error("barang.$i.foto.$n")<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
        @endfor
      </div>

      <div class="slot-video by-media-section pt-2 border-t border-gray-100 dark:border-gray-800">
        <div class="text-xs font-semibold text-gray-600 dark:text-gray-300">
          Video barang <span class="font-normal text-gray-500">(wajib 1 video, maks. 60 dtk / 20 MB)</span>
        </div>
        <div class="by-video-preview-wrap hidden" data-video-preview-wrap>
          <video class="video-preview" controls playsinline preload="metadata"></video>
          <button type="button" class="by-video-clear" data-video-clear aria-label="Hapus video">
            <svg aria-hidden="true" viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="by-video-drop">
          <x-ikon nama="video" class="w-4 h-4 shrink-0" />
          <span data-video-label>Pilih Video Barang</span>
          <input type="file" name="barang[{{ $i }}][video]" accept="video/*" class="in-video" aria-label="Pilih video barang" required>
        </div>
        <p data-draft-file-info class="hidden text-[11px] text-amber-700"></p>
        @error("barang.$i.video")<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
        <p class="info-video text-xs font-semibold text-green-700"></p>
        <p class="text-[11px] text-gray-500 leading-relaxed">Tunjukkan barang dari beberapa sisi. Untuk elektronik, perlihatkan barang menyala dan berfungsi.</p>
      </div>
    </div>
  </div>
</div>
