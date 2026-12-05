<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    const aturKategori = kategori => {
      const baris = kategori.closest('[data-form-barang]');
      const kondisi = baris && baris.querySelector('[data-kondisi-barang]');
      const infoMakanan = baris && baris.querySelector('[data-info-makanan]');
      const pilihan = kategori.selectedOptions[0];
      if (!kondisi || !infoMakanan || !pilihan) return;

      const makanan = pilihan.dataset.makanan === '1'
        || pilihan.textContent.trim().toLocaleLowerCase('id').includes('makanan');

      kondisi.querySelectorAll('option[data-label-umum]').forEach(option => {
        const perluPerbaikan = option.value === 'Perlu Perbaikan';
        option.textContent = makanan ? option.dataset.labelMakanan : option.dataset.labelUmum;
        option.hidden = makanan && perluPerbaikan;
        option.disabled = makanan && perluPerbaikan;
      });
      if (makanan && kondisi.value === 'Perlu Perbaikan') kondisi.value = '';

      infoMakanan.classList.toggle('hidden', !makanan);
      infoMakanan.querySelectorAll('[data-info-makanan-input]').forEach(input => {
        input.disabled = !makanan;
        input.required = makanan;
      });
    };

    document.querySelectorAll('[data-kategori-barang]').forEach(aturKategori);
    document.addEventListener('change', event => {
      if (event.target.matches('[data-kategori-barang]')) aturKategori(event.target);
    });
  })();
</script>
