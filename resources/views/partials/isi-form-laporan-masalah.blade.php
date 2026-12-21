@php
  $targetField = $targetField ?? 'permintaan_id';
  $targetId = $targetId ?? $permintaan->id;
  $kategoriForm = $kategoriForm ?? \App\Models\LaporanMasalah::kategoriUntuk(auth()->user()->role);
  $formKey = $formKey ?? (string) $targetId;
@endphp
<form method="POST" action="/laporan-masalah" enctype="multipart/form-data" data-pulihkan-form="laporan-{{ auth()->id() }}-{{ $formKey }}" class="mt-3 space-y-2" data-memuat="Mengirim laporan...">
  @csrf
  <input type="hidden" name="{{ $targetField }}" value="{{ $targetId }}">
  <div data-draft-status class="hidden rounded-lg border border-orange-200 bg-amber-50 p-3 text-xs text-amber-900" role="status"></div>
  <label class="laporan-masalah-label block text-xs font-semibold text-gray-700">Jenis masalah
    <select name="kategori" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2">
      @foreach ($kategoriForm as $nilai => $nama)<option value="{{ $nilai }}" @selected($pulihkanLaporanIni && old('kategori') === $nilai)>{{ $nama }}</option>@endforeach
    </select>
    @if ($pulihkanLaporanIni) @error('kategori')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror @endif
  </label>
  <label class="laporan-masalah-label block text-xs font-semibold text-gray-700">Ceritakan masalahnya
    <textarea name="pesan" required minlength="10" maxlength="1000" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2" placeholder="Jelaskan apa yang terjadi agar bisa ditindaklanjuti.">{{ $pulihkanLaporanIni ? old('pesan') : '' }}</textarea>
    @if ($pulihkanLaporanIni) @error('pesan')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror @endif
  </label>
  <div class="grid gap-3 sm:grid-cols-2">
    <div class="min-w-0 space-y-2">
      <label class="laporan-masalah-label block text-xs font-semibold text-gray-700">Foto (opsional, maks. 2 MB)
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-pratinjau-lampiran="foto" class="mt-1 block w-full text-xs">
        <span data-draft-file-info class="hidden mt-1 block text-[11px] font-normal text-amber-700"></span>
        @if ($pulihkanLaporanIni) @error('foto')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror @endif
      </label>
      <div data-pratinjau-media="foto" class="hidden min-w-0 items-center gap-2 rounded-lg border border-red-200 bg-white p-1.5">
        <img data-pratinjau-gambar alt="Pratinjau foto laporan" class="h-14 w-14 shrink-0 rounded object-cover">
        <span data-pratinjau-nama class="min-w-0 flex-1 truncate text-xs text-gray-600"></span>
        <button type="button" data-hapus-lampiran="foto" class="shrink-0 px-2 text-xs font-semibold text-red-700 hover:underline">Hapus</button>
      </div>
    </div>
    <div class="min-w-0 space-y-2">
      <label class="laporan-masalah-label block text-xs font-semibold text-gray-700">Video (opsional, maks. 20 MB)
        <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" data-pratinjau-lampiran="video" class="mt-1 block w-full text-xs">
        <span data-draft-file-info class="hidden mt-1 block text-[11px] font-normal text-amber-700"></span>
        @if ($pulihkanLaporanIni) @error('video')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror @endif
      </label>
      <div data-pratinjau-media="video" class="hidden min-w-0 items-center gap-2 rounded-lg border border-red-200 bg-white p-1.5">
        <video data-pratinjau-video controls preload="metadata" class="h-20 w-36 shrink-0 rounded bg-black"></video>
        <span data-pratinjau-nama class="min-w-0 flex-1 truncate text-xs text-gray-600"></span>
        <button type="button" data-hapus-lampiran="video" class="shrink-0 px-1 text-xs font-semibold text-red-700 hover:underline">Hapus</button>
      </div>
    </div>
  </div>
  @if ($pulihkanLaporanIni) @error('laporan')<p class="text-red-700">{{ $message }}</p>@enderror @endif
  <button class="laporan-masalah-submit rounded-lg bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800">Kirim laporan</button>
</form>
