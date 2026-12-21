<script nonce="{{ $cspNonce ?? '' }}">
  (() => {
    const W = @json(config('wilayah'));
    const awal = {!! ($lat0 ?? null) && ($lng0 ?? null) ? '['.((float) $lat0).', '.((float) $lng0).']' : 'null' !!};
    let batas = L.latLngBounds([W.batas.lat_min, W.batas.lng_min], [W.batas.lat_max, W.batas.lng_max]);
    let poligon = [];   // tiap poligon = daftar cincin, tiap cincin = [[lng, lat], ...]

    const map = L.map('map', { maxBounds: batas.pad(0.15), maxBoundsViscosity: 1.0, minZoom: 9 })
      .setView(awal ?? W.pusat, awal ? 14 : W.zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors' }).addTo(map);
    let marker = awal ? L.marker(awal).addTo(map) : null;
    let areaDiarahkan = Boolean(awal);

    const kecamatanTerpilih = document.getElementById('kecamatan');
    const desaTerpilih = document.getElementById('desaKelurahan');
    const statusWilayah = document.getElementById('status-peta-wilayah');
    if (kecamatanTerpilih && desaTerpilih && statusWilayah) {
      let nomorPencarian = 0;
      const arahkanKeDesa = async (wilayahDiubah = false) => {
        const desa = desaTerpilih.value;
        const kecamatan = kecamatanTerpilih.value;
        if (!kecamatan) return;
        if (wilayahDiubah) {
          if (marker) map.removeLayer(marker);
          marker = null;
          document.getElementById('lat').value = '';
          document.getElementById('lng').value = '';
        }
        const area = desa ? desa + ', ' + kecamatan : 'Kecamatan ' + kecamatan;
        const nomor = ++nomorPencarian;

        statusWilayah.textContent = 'Mencari ' + area + ' di peta…';
        statusWilayah.className = 'mt-1 text-xs text-gray-500';
        try {
          const parameter = new URLSearchParams({ lokasi: area });
          const respons = await fetch('/lokasi/cari?' + parameter.toString(), { headers: { Accept: 'application/json' } });
          const data = await respons.json();
          if (nomor !== nomorPencarian) return;
          if (!respons.ok) throw new Error(data.message || 'Area tidak ditemukan.');

          const titik = [data.latitude, data.longitude];
          areaDiarahkan = true;
          map.flyTo(titik, 15);
          statusWilayah.textContent = desa
            ? 'Peta diarahkan ke ' + desa + ', Kecamatan ' + kecamatan + '. Klik titik lokasimu yang tepat.'
            : 'Peta diarahkan ke Kecamatan ' + kecamatan + '. Pilih desa untuk mempersempit area, lalu klik titik lokasimu.';
          statusWilayah.className = 'mt-1 text-xs text-green-800';
        } catch (error) {
          if (nomor !== nomorPencarian) return;
          statusWilayah.textContent = error.message || 'Pencarian gagal. Kamu tetap bisa memilih titik langsung di peta.';
          statusWilayah.className = 'mt-1 text-xs text-red-600';
        }
      };

      kecamatanTerpilih.addEventListener('change', () => arahkanKeDesa(true));
      desaTerpilih.addEventListener('change', () => arahkanKeDesa(true));
      if (kecamatanTerpilih.value) arahkanKeDesa();
    }

    const inputArea = document.getElementById('area-lokasi');
    const tombolCari = document.querySelector('[data-cari-lokasi]');
    const statusCari = document.querySelector('[data-status-lokasi]');
    if (inputArea && tombolCari && statusCari) {
      const cariArea = async () => {
        const area = inputArea.value.trim();
        if (area.length < 2) {
          statusCari.textContent = 'Masukkan nama desa atau kecamatan terlebih dahulu.';
          statusCari.className = 'text-xs text-red-600';
          inputArea.focus();
          return;
        }

        tombolCari.disabled = true;
        statusCari.textContent = 'Mencari area di Boyolali…';
        statusCari.className = 'text-xs text-gray-500';
        try {
          const parameter = new URLSearchParams({ lokasi: area });
          const respons = await fetch('/lokasi/cari?' + parameter.toString(), { headers: { Accept: 'application/json' } });
          const data = await respons.json();
          if (!respons.ok) throw new Error(data.message || 'Area tidak ditemukan.');

          const titik = [data.latitude, data.longitude];
          areaDiarahkan = true;
          map.flyTo(titik, 15);
          statusCari.textContent = 'Peta diarahkan ke ' + data.nama + '. Klik titik pengambilan yang tepat pada peta.';
          statusCari.className = 'text-xs text-green-800';
        } catch (error) {
          statusCari.textContent = error.message || 'Pencarian area gagal. Tentukan titik langsung di peta.';
          statusCari.className = 'text-xs text-red-600';
        } finally {
          tombolCari.disabled = false;
        }
      };
      tombolCari.addEventListener('click', cariArea);
      inputArea.addEventListener('change', () => {
        if (document.activeElement === tombolCari) return;
        cariArea();
      });
      inputArea.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
          event.preventDefault();
          cariArea();
        }
      });
    }

    const gaya = { color: '#15803d', weight: 2, fillColor: '#16a34a', fillOpacity: 0.07, interactive: false };

    const dalamCincin = (lat, lng, c) => {
      let di = false;
      for (let i = 0, j = c.length - 1; i < c.length; j = i++) {
        const [xi, yi] = c[i], [xj, yj] = c[j];
        if ((yi > lat) !== (yj > lat) && lng < (xj - xi) * (lat - yi) / (yj - yi) + xi) di = !di;
      }
      return di;
    };
    const dalam = (lat, lng) => {
      if (!poligon.length) return batas.contains([lat, lng]);
      return poligon.some(p => dalamCincin(lat, lng, p[0]) && !p.slice(1).some(h => dalamCincin(lat, lng, h)));
    };
    const kumpul = n => {
      if (!n) return [];
      if (n.type === 'FeatureCollection') return n.features.flatMap(kumpul);
      if (n.type === 'Feature') return kumpul(n.geometry);
      if (n.type === 'Polygon') return [n.coordinates];
      if (n.type === 'MultiPolygon') return n.coordinates;
      return [];
    };

    // Batas wilayah sebenarnya; bila berkas tidak ada, pakai kotak batas
    fetch('/geojson/wilayah.geojson')
      .then(r => (r.ok ? r.json() : null))
      .then(geo => {
        if (!geo) { L.rectangle(batas, gaya).addTo(map); return; }
        poligon = kumpul(geo);
        const lapis = L.geoJSON(geo, { style: () => gaya, interactive: false }).addTo(map);
        batas = lapis.getBounds();
        map.setMaxBounds(batas.pad(0.15));
        if (!awal && !areaDiarahkan) map.fitBounds(batas);
      })
      .catch(() => L.rectangle(batas, gaya).addTo(map));

    map.on('click', e => {
      if (!dalam(e.latlng.lat, e.latlng.lng)) {
        alert('Titik harus berada di wilayah layanan ' + W.nama + ' (area berwarna hijau).');
        return;
      }
      marker ? marker.setLatLng(e.latlng) : marker = L.marker(e.latlng).addTo(map);
      document.getElementById('lat').value = e.latlng.lat.toFixed(7);
      document.getElementById('lng').value = e.latlng.lng.toFixed(7);
    });
  })();
</script>
