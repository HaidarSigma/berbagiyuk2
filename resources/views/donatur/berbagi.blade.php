<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bagikan Barang - BerbagiYuk</title>
  @include('partials.head-asset')
  <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
  <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
</head>
<body class="site-publik flex min-h-screen flex-col bg-gray-50 text-gray-800 font-sans">
  @php $kunci = array_keys(old('barang', [0 => []])); @endphp

  @include('partials.navbar-publik', ['sembunyikanCari' => true])

  <main class="by-berbagi-wrap flex-1">
    {{-- Banner Header --}}
    <header class="by-berbagi-hero">
      <div class="space-y-2 max-w-xl">
        <a href="/aturan" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-green-800 border border-green-200 hover:bg-white transition dark:bg-gray-800 dark:border-green-800 dark:text-green-400">
          <x-ikon nama="dokumen" class="w-3.5 h-3.5" />
          <span>Baca dulu Aturan Barang supaya tidak ditolak →</span>
        </a>
        <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight text-green-900 dark:text-white pt-1">Bagikan Barang</h1>
        <p class="text-sm md:text-base text-gray-600 dark:text-gray-300 leading-relaxed">
          Yuk, berbagi barang layak pakai yang sudah jarang terpakai agar manfaatnya terus berlanjut untuk mereka yang membutuhkan.
        </p>
      </div>

      {{-- Ilustrasi Kotak Donasi --}}
      <svg class="by-berbagi-hero-art" viewBox="0 0 210 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <ellipse cx="105" cy="126" rx="76" ry="11" fill="#15803d" fill-opacity="0.12"/>
        <path d="M22 108C10 92 14 68 32 58C30 76 38 96 52 108H22Z" fill="#22c55e" fill-opacity="0.35"/>
        <path d="M188 108C200 90 194 64 176 54C178 72 170 94 156 108H188Z" fill="#16a34a" fill-opacity="0.3"/>
        <path d="M174 36L194 42L180 60" stroke="#15803d" stroke-opacity="0.25" stroke-width="0"/>
        <path d="M52 58L105 34L158 58L105 82L52 58Z" fill="#f7c58c"/>
        <path d="M52 58L105 82V124L52 100V58Z" fill="#e9ad6a"/>
        <path d="M158 58L105 82V124L158 100V58Z" fill="#d9964f"/>
        <path d="M52 58L38 45L90 22L105 34L52 58Z" fill="#fbd7a9"/>
        <path d="M158 58L174 44L122 22L105 34L158 58Z" fill="#f5c080"/>
        <path d="M78 96C72 90 72 82 78 79C82 77 86 80 88 83C90 80 94 77 98 79C104 82 104 90 98 96L88 105L78 96Z" fill="#b45309" fill-opacity="0.38"/>
        <path d="M132 18C128 14 128 9 132 7C134.5 5.8 137 7.5 138 9.5C139 7.5 141.5 5.8 144 7C148 9 148 14 144 18L138 23L132 18Z" fill="#15803d"/>
        <path d="M56 30C53.5 27.5 53.5 24 56 22.8C57.6 22 59.2 23 60 24.4C60.8 23 62.4 22 64 22.8C66.5 24 66.5 27.5 64 30L60 33.5L56 30Z" fill="#22c55e" fill-opacity="0.75"/>
      </svg>
    </header>

    {{-- Form Utama --}}
    <form method="POST" action="/berbagi" enctype="multipart/form-data"
          data-pulihkan-form="donasi-{{ auth()->id() }}"
          data-memuat="Mohon menunggu, sedang mengunggah..."
          class="by-berbagi-card">
      @csrf

      <div data-draft-status class="hidden mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900" role="status"></div>

      @if ($errors->any())
        <div class="mb-5 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl p-3.5 space-y-0.5">
          @foreach (array_unique($errors->all()) as $e)<p>• {{ $e }}</p>@endforeach
        </div>
      @endif

      {{-- LANGKAH 1: Kampanye Bantuan --}}
      @if ($kebutuhanAktif->isNotEmpty())
        <section>
          <div class="by-step-head">
            <span class="by-step-badge">1</span>
            <h2 class="by-step-title">Salurkan untuk kampanye bantuan <span class="font-normal text-sm text-gray-500">(opsional)</span></h2>
          </div>

          <div class="by-campaign-grid">
            <div>
              <select id="kebutuhanMendesak" name="kebutuhan_mendesak_id" data-kebutuhan-campaign class="by-field-input" style="margin-top:0">
                <option value="">Donasi umum</option>
                @foreach ($kebutuhanAktif as $kebutuhan)
                  <option value="{{ $kebutuhan->id }}" data-keterangan="{{ $kebutuhan->keterangan }}" @selected((string) old('kebutuhan_mendesak_id', $kebutuhanTerpilih) === (string) $kebutuhan->id)>
                    {{ $kebutuhan->judul }} — {{ $kebutuhan->lokasi }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="by-info-chip">
              <x-ikon nama="pengumuman" class="w-6 h-6 shrink-0" />
              <div>
                <p data-kebutuhan-campaign-info class="hidden font-semibold"></p>
                <p>Pilih kampanye, lalu tentukan kebutuhan yang cocok untuk setiap barang yang kamu sumbangkan.</p>
              </div>
            </div>
          </div>
        </section>

        <div class="by-berbagi-divider"></div>
      @endif

      {{-- LANGKAH 2: Barang yang Dibagikan --}}
      <section>
        <div class="by-step-head">
          <span class="by-step-badge">{{ $kebutuhanAktif->isNotEmpty() ? '2' : '1' }}</span>
          <h2 class="by-step-title">Barang yang dibagikan</h2>
        </div>

        <div id="daftarBarang" class="space-y-4">
          @foreach ($kunci as $i)
            @include('donatur._baris-barang', ['i' => $i, 'kategori' => $kategori, 'kebutuhanAktif' => $kebutuhanAktif])
          @endforeach
        </div>

        <button type="button" data-aksi="tambah" class="mt-4 w-full border-2 border-dashed border-green-700 text-green-800 rounded-xl py-2.5 text-sm font-semibold hover:bg-green-50 transition">
          + Tambah barang
        </button>
        <p class="mt-2 text-xs text-gray-500">Maksimal 5 barang per donasi. Tiap barang wajib 3 foto dan 1 video. Semua barang diambil dari lokasi yang sama.</p>
      </section>

      <div class="by-berbagi-divider"></div>

      {{-- LANGKAH 3: Lokasi Pengambilan --}}
      <section class="space-y-4">
        <div class="by-step-head" style="margin-bottom:0">
          <span class="by-step-badge">{{ $kebutuhanAktif->isNotEmpty() ? '3' : '2' }}</span>
          <h2 class="by-step-title">Lokasi Pengambilan</h2>
        </div>

        <div class="by-lokasi-bar">
          <div>
            <label for="area-lokasi" class="by-field-label">Area (tampil di publik) <span class="text-red-600">*</span></label>
            <input id="area-lokasi" name="lokasi" value="{{ old('lokasi') }}" placeholder="Contoh: Boyolali, Penggung" class="by-field-input" required>
          </div>
          <button type="button" data-cari-lokasi class="by-btn-submit w-full" style="padding:.62rem 1.25rem">
            <x-ikon nama="lokasi" class="w-4 h-4" />
            <span>Cari di peta</span>
          </button>
        </div>
        <p data-status-lokasi class="text-xs text-gray-500" aria-live="polite">Isi area lalu pilih Cari di peta; setelah itu klik titik pengambilan yang tepat.</p>

        <div>
          <p class="text-xs text-gray-500 mb-1.5">Klik peta untuk menandai titik pengambilan (hanya dilihat admin dan petugas)</p>
          <div id="map" class="h-64 rounded-xl border border-gray-200 z-0 overflow-hidden"></div>
          <input type="hidden" name="latitude" id="lat" value="{{ old('latitude') }}">
          <input type="hidden" name="longitude" id="lng" value="{{ old('longitude') }}">
        </div>
      </section>

      <div class="by-berbagi-divider"></div>

      {{-- Syarat Penerima --}}
      <section class="space-y-2.5">
        <div data-syarat-penerima-umum>
          <p class="by-field-label mb-2">Boleh diambil oleh <span class="font-normal text-gray-500">(berlaku untuk semua barang)</span></p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach (\App\Models\Barang::JENIS as $v => $l)
              <label class="by-check-pill">
                <input type="checkbox" name="syarat_penerima[]" value="{{ $v }}" @checked(in_array($v, old('syarat_penerima', array_keys(\App\Models\Barang::JENIS)))) class="shrink-0">
                <span>{{ $l }}</span>
              </label>
            @endforeach
          </div>
        </div>
        <div data-syarat-penerima-korban class="hidden rounded-xl border border-green-200 bg-green-50 p-3.5 text-sm text-green-900">
          <input type="hidden" name="syarat_penerima[]" value="korban_bencana" disabled data-syarat-korban-input>
          Barang kampanye ini khusus disalurkan kepada penerima kategori korban bencana.
        </div>
      </section>

      {{-- Pernyataan Kepemilikan --}}
      <label class="mt-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 cursor-pointer">
        <input type="checkbox" name="pernyataan_kepemilikan" value="1" @checked(old('pernyataan_kepemilikan')) required class="mt-1 shrink-0">
        <span>Saya menyatakan barang ini milik saya atau saya berwenang untuk menyumbangkannya.</span>
      </label>

      {{-- Tombol Aksi --}}
      <div class="by-actions-bar mt-5">
        <button type="reset" class="by-btn-reset">
          <svg aria-hidden="true" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
          <span>Reset</span>
        </button>
        <button type="submit" class="by-btn-submit">
          <x-ikon nama="cek" class="w-4 h-4" />
          <span>Kirim untuk Diverifikasi</span>
        </button>
      </div>
    </form>
  </main>

  <template id="tplBaris">@include('donatur._baris-barang', ['i' => '__I__', 'kategori' => $kategori, 'kebutuhanAktif' => $kebutuhanAktif])</template>

  <script nonce="{{ $cspNonce ?? '' }}">
  let n = {{ max(array_map('intval', $kunci)) + 1 }};
  const daftar = document.getElementById('daftarBarang');
  const nomori = () => daftar.querySelectorAll('.baris-barang .no').forEach((el, i) => el.textContent = i + 1);
  const pilihanKampanye = document.querySelector('[data-kebutuhan-campaign]');

  function aturPilihanKebutuhan() {
    const kampanyeId = pilihanKampanye ? pilihanKampanye.value : '';
    daftar.querySelectorAll('[data-kebutuhan-item]').forEach(select => {
      const wrapper = select.closest('[data-kebutuhan-item-wrap]');
      const perluPilih = Boolean(kampanyeId);
      const satuan = select.closest('[data-form-barang]').querySelector('[data-satuan-barang]');
      wrapper.classList.toggle('hidden', !perluPilih);
      select.disabled = !perluPilih;
      select.required = perluPilih;

      [...select.options].forEach(option => {
        if (!option.value) return;
        const cocok = option.dataset.kampanye === kampanyeId;
        option.hidden = !cocok;
        option.disabled = !cocok;
      });

      const pilihan = select.selectedOptions[0];
      if (pilihan && pilihan.value && pilihan.dataset.kampanye !== kampanyeId) select.value = '';
      const pilihanAktif = select.selectedOptions[0];
      if (perluPilih && pilihanAktif && pilihanAktif.value) {
        satuan.value = pilihanAktif.dataset.satuan;
        satuan.readOnly = true;
      } else {
        satuan.readOnly = false;
      }
    });
  }

  function tambah() {
    if (daftar.children.length >= 5) { alert('Maksimal 5 barang dalam satu donasi.'); return; }
    daftar.insertAdjacentHTML('beforeend', document.getElementById('tplBaris').innerHTML.replaceAll('__I__', n++));
    nomori();
    aturPilihanKebutuhan();
  }
  function hapus(tombol) {
    if (daftar.children.length <= 1) { alert('Minimal satu barang.'); return; }
    tombol.closest('.baris-barang').remove();
    nomori();
  }

  document.querySelector('[data-aksi="tambah"]').addEventListener('click', tambah);
  if (pilihanKampanye) pilihanKampanye.addEventListener('change', aturPilihanKebutuhan);

  daftar.addEventListener('click', e => {
    const tombolHapus = e.target.closest('[data-aksi="hapus"]');
    if (tombolHapus) { hapus(tombolHapus); return; }

    const tombolKurang = e.target.closest('[data-qty-dec]');
    const tombolTambah = e.target.closest('[data-qty-inc]');
    if (tombolKurang || tombolTambah) {
      const wrap = e.target.closest('.by-qty-stepper');
      const input = wrap?.querySelector('input[type="number"]');
      if (!input) return;
      const val = parseFloat(input.value) || 0;
      const next = tombolTambah ? val + 1 : Math.max(1, val - 1);
      input.value = Number.isInteger(next) ? next : next.toFixed(2);
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });

  daftar.addEventListener('invalid', e => {
    const jenis = e.target.matches('[data-kategori-barang]') ? 'kategori'
      : e.target.matches('[data-kondisi-barang]') ? 'kondisi' : null;
    if (!jenis) return;
    const pesan = 'Pilih ' + jenis + ' barang sebelum mengirim.';
    e.target.setCustomValidity(pesan);
    e.target.closest('[data-form-barang]').querySelector('[data-peringatan-' + jenis + ']').classList.remove('hidden');
  }, true);

  daftar.addEventListener('change', e => {
    const jenis = e.target.matches('[data-kategori-barang]') ? 'kategori'
      : e.target.matches('[data-kondisi-barang]') ? 'kondisi' : null;
    if (!jenis) return;
    const peringatan = e.target.closest('[data-form-barang]').querySelector('[data-peringatan-' + jenis + ']');
    if (e.target.value) {
      e.target.setCustomValidity('');
      peringatan.classList.add('hidden');
    } else if (!peringatan.classList.contains('hidden')) {
      e.target.setCustomValidity('Pilih ' + jenis + ' barang sebelum mengirim.');
    }
  });

  // Reset form ikut membersihkan preview foto, video & teks info video
  document.querySelector('form[action="/berbagi"]').addEventListener('reset', () => {
    window.setTimeout(() => {
      daftar.querySelectorAll('.slot-foto').forEach(slot => slot.classList.remove('has-file'));
      daftar.querySelectorAll('.slot-preview').forEach(img => { img.src = ''; img.classList.add('hidden'); });
      daftar.querySelectorAll('.slot-clear').forEach(btn => btn.classList.add('hidden'));
      daftar.querySelectorAll('[data-video-preview-wrap]').forEach(wrap => wrap.classList.add('hidden'));
      daftar.querySelectorAll('.video-preview').forEach(v => { v.pause(); v.removeAttribute('src'); v.load(); });
      daftar.querySelectorAll('[data-video-label]').forEach(el => { el.textContent = 'Pilih Video Barang'; });
      daftar.querySelectorAll('.info-video').forEach(el => { el.textContent = ''; });
      aturPilihanKebutuhan();
    }, 0);
  });

  nomori();
  aturPilihanKebutuhan();
  </script>
  @include('partials.aturan-kategori-makanan')
  @include('partials.peta-pilih', ['lat0' => old('latitude'), 'lng0' => old('longitude')])
  @include('donatur._media-js')
  @include('partials.notifikasi-toast')
  @include('partials.interaksi')
</body>
</html>
