<div data-kebutuhan-row class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_8rem_8rem_auto] items-end gap-2 rounded-lg border border-gray-200 p-3">
  <input type="hidden" name="items[{{ $index }}][id]" value="{{ $itemData['id'] ?? '' }}">
  <label class="text-xs font-semibold text-gray-600">Barang yang dibutuhkan
    <input name="items[{{ $index }}][nama]" value="{{ $itemData['nama'] ?? '' }}" placeholder="Contoh: Selimut" maxlength="150" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm" required>
  </label>
  <label class="text-xs font-semibold text-gray-600">Target jumlah
    <input type="number" name="items[{{ $index }}][jumlah_target]" value="{{ $itemData['jumlah_target'] ?? '' }}" min="0.01" max="99999999.99" step="0.01" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm" required>
  </label>
  <label class="text-xs font-semibold text-gray-600">Satuan
    <input name="items[{{ $index }}][satuan]" value="{{ $itemData['satuan'] ?? '' }}" placeholder="buah, kg, dus" maxlength="30" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm" required>
  </label>
  <button type="button" data-hapus-kebutuhan class="px-2 py-2 text-xs font-semibold text-red-600 hover:text-red-700">Hapus</button>
</div>
