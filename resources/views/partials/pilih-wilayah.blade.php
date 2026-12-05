@php
  $kecamatanTerpilih = old('kecamatan', $kecamatan ?? '');
  $desaTerpilih = old('desa_kelurahan', $desaKelurahan ?? '');
  $daftarDesa = config('wilayah.desa_kelurahan.'.$kecamatanTerpilih, []);
@endphp
<div class="space-y-2">
  <div>
    <label for="kecamatan" class="block text-sm font-semibold text-gray-700">Kecamatan di Boyolali</label>
    <select id="kecamatan" name="kecamatan" class="w-full border rounded-lg px-3 py-2 bg-white" required>
      <option value="">Pilih kecamatan</option>
      @foreach (config('wilayah.kecamatan') as $pilihanKecamatan)
        <option value="{{ $pilihanKecamatan }}" @selected($kecamatanTerpilih === $pilihanKecamatan)>{{ $pilihanKecamatan }}</option>
      @endforeach
    </select>
  </div>
  <div>
    <label for="desaKelurahan" class="block text-sm font-semibold text-gray-700">Desa/Kelurahan</label>
    <select id="desaKelurahan" name="desa_kelurahan" class="w-full border rounded-lg px-3 py-2 bg-white" required>
      <option value="">Pilih desa/kelurahan</option>
      @foreach ($daftarDesa as $pilihanDesa)
        <option value="{{ $pilihanDesa }}" @selected($desaTerpilih === $pilihanDesa)>{{ $pilihanDesa }}</option>
      @endforeach
    </select>
  </div>
  <p class="text-xs text-gray-500">Pilih kecamatan terlebih dahulu. Desa/kelurahan akan menyesuaikan pilihanmu. Data wilayah: <a href="https://wilayah.id/" target="_blank" rel="noopener" class="underline">wilayah.id</a> (pembaruan 4 Juli 2025).</p>
</div>
<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    const kecamatan = document.getElementById('kecamatan');
    const desaKelurahan = document.getElementById('desaKelurahan');
    const daftarDesa = @json(config('wilayah.desa_kelurahan'));
    const desaAwal = @json($desaTerpilih);

    const perbaruiDesa = (desaDipilih = '') => {
      const pilihan = daftarDesa[kecamatan.value] || [];
      desaKelurahan.replaceChildren(new Option('Pilih desa/kelurahan', ''));
      pilihan.forEach(nama => desaKelurahan.add(new Option(nama, nama)));
      desaKelurahan.value = pilihan.includes(desaDipilih) ? desaDipilih : '';
    };

    kecamatan.addEventListener('change', () => perbaruiDesa());
    perbaruiDesa(desaAwal);
  })();
</script>
