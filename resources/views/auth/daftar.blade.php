<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar - BerbagiYuk</title>
  @include('partials.head-asset')
  <link rel="stylesheet" href="{{ asset("vendor/leaflet/leaflet.css") }}">
  <script src="{{ asset("vendor/leaflet/leaflet.js") }}"></script>
  <style>
    /* Paksa tema gelap pada form daftar */
    html.dark .bg-amber-50,
    html.dark .bg-green-50,
    html.dark .bg-white {
      background-color: #111a2c !important;
    }
    html.dark .text-amber-900,
    html.dark .text-gray-800,
    html.dark .text-gray-700,
    html.dark .text-gray-600,
    html.dark .text-black {
      color: #f3f4f6 !important;
    }
    html.dark .text-gray-500 {
      color: #9aa6b8 !important;
    }
    html.dark .border-amber-300,
    html.dark .border-gray-300,
    html.dark .border-gray-200 {
      border-color: #263249 !important;
    }
    html.dark select,
    html.dark input,
    html.dark textarea {
      background-color: #182339 !important;
      color: #e5e7eb !important;
      border-color: #263249 !important;
    }
  </style>
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 py-12 font-sans text-gray-800">
  <a href="/" aria-label="Kembali ke Beranda" class="fixed left-4 top-4 z-50 inline-flex items-center gap-2 rounded-full border border-green-200 bg-white/90 px-4 py-2 text-sm font-semibold text-green-800 shadow-sm hover:bg-green-50">
    <span aria-hidden="true">←</span><span>Beranda</span>
  </a>
  <div class="by-auth-card by-auth-split by-auth-split-daftar">
    <aside class="by-auth-aside">
      <div class="by-auth-aside-sticky">
        <div class="flex items-center gap-3">
          <div class="h-11 w-11 rounded-2xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
            <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="Logo BerbagiYuk" class="h-full w-full object-contain">
          </div>
          <div>
            <div class="text-lg font-extrabold leading-none text-green-900 dark:text-white">BerbagiYuk</div>
            <div class="text-[11px] mt-0.5 text-gray-600 dark:text-gray-300">Berbagi Sedikit, Berarti Banyak.</div>
          </div>
        </div>

        <div class="space-y-3">
          <span class="by-auth-aside-badge"><x-ikon nama="tunas" class="w-3.5 h-3.5" /> Gabung Bareng Kami</span>
          <h2 class="text-2xl font-extrabold leading-snug text-gray-900 dark:text-white">Satu akun untuk mulai berbagi atau minta bantuan.</h2>
          <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">Daftar sebentar saja, setelah itu kamu bisa langsung bagikan barang atau ajukan kebutuhan.</p>
        </div>

        <ul class="by-auth-aside-list">
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Pakai NIK supaya akun tetap asli dan terpercaya.</span></li>
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Alamat dan nomor HP aman, nggak bakal tampil ke publik.</span></li>
          <li><span class="by-auth-aside-check"><x-ikon nama="cek" class="w-3 h-3" /></span><span>Setiap barang yang diantar tercatat rapi sampai diterima.</span></li>
        </ul>
      </div>
    </aside>

    <form id="formDaftar" method="POST" action="/daftar" enctype="multipart/form-data" data-memuat="Mendaftar..." class="p-5 sm:p-8 space-y-4">
      @csrf
      <div class="flex md:hidden items-center gap-3 pb-3 border-b border-gray-100">
        <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="Logo BerbagiYuk" class="h-11 w-11 object-contain">
        <div>
          <div class="text-lg font-extrabold text-green-800 leading-none">BerbagiYuk</div>
          <div class="text-[11px] text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</div>
        </div>
      </div>
    <div>
      <h1 class="text-2xl font-extrabold text-gray-900">Daftar Akun Baru</h1>
      <p class="text-xs text-gray-500 mt-1">Bergabung sebagai donatur atau penerima bantuan terverifikasi.</p>
    </div>
    @if ($errors->any())
      <div class="text-sm text-red-600">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    <div class="space-y-2 rounded-lg border border-green-200 dark:border-green-800 bg-white/70 dark:bg-gray-900/30 p-3">
      <label for="nikDemo" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">NIK</label>
      <div class="flex gap-2">
        <input id="nikDemo" inputmode="numeric" maxlength="16" autocomplete="off" class="min-w-0 flex-1 border rounded-lg px-3 py-2" placeholder="Masukkan 16 digit NIK">
        <button type="button" id="btnVerifikasiNikDemo" class="shrink-0 rounded-lg bg-green-800 px-3 py-2 text-sm font-semibold text-white hover:bg-green-900">Verifikasi</button>
      </div>
      <input type="hidden" name="nik" id="nikTerverifikasi" value="{{ old('nik') }}">
      <p id="statusNikDemo" class="text-xs text-gray-600 dark:text-gray-300" role="status" aria-live="polite"></p>
    </div>

    <div class="flex items-center gap-4 text-sm leading-none">
      <label class="inline-flex items-center gap-1.5"><input type="radio" name="role" value="donatur" class="relative -top-px m-0 shrink-0" {{ old('role', 'donatur') == 'donatur' ? 'checked' : '' }}> Donatur</label>
      <label class="inline-flex items-center gap-1.5"><input type="radio" name="role" value="penerima" class="relative -top-px m-0 shrink-0" {{ old('role') == 'penerima' ? 'checked' : '' }}> Penerima</label>
    </div>

    <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap" class="w-full border rounded-lg px-3 py-2" required>
    <div class="space-y-1">
      <label for="tanggalLahir" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Tanggal lahir</label>
      <input id="tanggalLahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" max="{{ now()->format('Y-m-d') }}" class="w-full border rounded-lg px-3 py-2" required>
      <p class="text-xs text-gray-500">Tanggal lahir harus sesuai dengan tanggal yang tercantum pada NIK.</p>
    </div>
    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" class="w-full border rounded-lg px-3 py-2" required>
    <input name="no_hp" value="{{ old('no_hp') }}" placeholder="No. HP" class="w-full border rounded-lg px-3 py-2" required>
    <div class="relative">
      <input id="password" type="password" name="password" placeholder="Password (min. 12 karakter)" class="w-full border rounded-lg px-3 py-2 pr-20" required>
      <button type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false" class="absolute inset-y-0 right-3 text-sm text-green-800">Lihat</button>
    </div>
    @include('partials.syarat-password')
    <div class="relative">
      <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi password" class="w-full border rounded-lg px-3 py-2 pr-20" required>
      <button type="button" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-pressed="false" class="absolute inset-y-0 right-3 text-sm text-green-800">Lihat</button>
    </div>

    {{-- Khusus penerima --}}
    <div id="boxPenerima" class="hidden space-y-3 bg-green-50 dark:bg-green-900/20 rounded-xl p-4">
      <div class="space-y-1.5">
        <label for="jenisPenerima" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Jenis penerima</label>
        <select id="jenisPenerima" name="jenis_penerima" class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">
          <option value="">Pilih jenis penerima</option>
          @foreach (['keluarga_kurang_mampu' => 'Keluarga kurang mampu', 'panti_yayasan' => 'Panti asuhan / yayasan', 'korban_bencana' => 'Korban bencana', 'pelajar' => 'Pelajar'] as $v => $l)
            <option value="{{ $v }}" @selected(old('jenis_penerima') == $v)>{{ $l }}</option>
          @endforeach
        </select>
      </div>

      <div id="boxPanti" class="hidden space-y-1.5">
        <label for="lembagaPanti" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Nama panti asuhan/yayasan</label>
        <select id="lembagaPanti" name="lembaga_panti" class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">
          <option value="">Pilih panti/yayasan</option>
          @foreach (config('wilayah.panti') as $idPanti => $namaPanti)
            <option value="{{ $idPanti }}" @selected(old('lembaga_panti') === $idPanti)>{{ $namaPanti }}</option>
          @endforeach
          <option value="lainnya" @selected(old('lembaga_panti') === 'lainnya')>Panti/yayasan lain</option>
        </select>
        <div id="boxPantiLainnya" class="hidden">
          <label for="namaPantiLainnya" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Nama resmi panti/yayasan</label>
          <input id="namaPantiLainnya" name="nama_lembaga_lain" value="{{ old('nama_lembaga_lain') }}" maxlength="150" class="w-full border rounded-lg px-3 py-2" placeholder="Masukkan nama panti/yayasan">
        </div>
        <p class="text-xs text-gray-500">Jika nama panti/yayasan belum ada di daftar, pilih “Panti/yayasan lain”.</p>
      </div>

      <section class="rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-3 space-y-1.5" role="status" aria-live="polite">
        <p class="text-xs font-bold uppercase tracking-wide text-amber-900 dark:text-amber-400">Dokumen wajib disiapkan</p>
        <p id="labelDokumenPenerima" class="text-sm leading-relaxed font-semibold text-gray-800 dark:text-gray-200">Pilih jenis penerima untuk melihat dokumen yang perlu disiapkan.</p>
      </section>

      <div class="space-y-1.5">
        <label for="dokumenPenerima" class="block text-sm font-semibold text-gray-800">Unggah dokumen</label>
        <input id="dokumenPenerima" type="file" name="dokumen" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm">
        <p id="petunjukDokumenPenerima" class="text-xs leading-relaxed text-gray-600">JPG, PNG, atau PDF, maksimal 2 MB. Jika ada beberapa halaman, gabungkan menjadi satu PDF.</p>
      </div>
    </div>

    <div class="space-y-2">
      @include('partials.pilih-wilayah')
      <label for="alamat" class="block text-sm font-semibold text-gray-700">Alamat jalan dan RT/RW</label>
      <textarea id="alamat" name="alamat" placeholder="Contoh: Dukuh ..., RT 01/RW 02" class="w-full border rounded-lg px-3 py-2" required>{{ old('alamat') }}</textarea>
      <p class="text-xs text-gray-500">Desa/kelurahan, kecamatan, Kabupaten Boyolali, dan Jawa Tengah akan ditambahkan otomatis ke alamat.</p>
    </div>

    <div>
      <p class="text-sm text-gray-600 mb-1">Klik peta untuk menandai lokasimu</p>
      <div id="map" class="h-64 rounded-lg z-0"></div>
      <p id="status-peta-wilayah" class="mt-1 text-xs text-gray-500" aria-live="polite">Pilih desa dan kecamatan untuk mengarahkan peta ke area tersebut, lalu tandai titik lokasimu.</p>
      <input type="hidden" name="latitude" id="lat" value="{{ old('latitude') }}">
      <input type="hidden" name="longitude" id="lng" value="{{ old('longitude') }}">
    </div>

    <button class="w-full bg-green-800 text-white rounded-lg py-2 font-semibold">Daftar</button>
    <p class="text-xs text-center text-gray-500">Foto profil dapat ditambahkan nanti melalui Pengaturan. Lihat <a href="/privasi" class="text-green-800 underline">Privasi &amp; Keamanan Data</a> untuk mengetahui bagaimana data akun dan dokumen digunakan.</p>
    <p class="text-sm text-center text-gray-500">Sudah punya akun? <a href="/masuk" class="text-green-800">Masuk</a></p>
    </form>
  </div>

  <script nonce="{{ $cspNonce ?? '' }}">
  const box = document.getElementById('boxPenerima');
  const jenisPenerima = document.getElementById('jenisPenerima');
  const boxPanti = document.getElementById('boxPanti');
  const lembagaPanti = document.getElementById('lembagaPanti');
  const boxPantiLainnya = document.getElementById('boxPantiLainnya');
  const namaPantiLainnya = document.getElementById('namaPantiLainnya');
  const labelDokumen = document.getElementById('labelDokumenPenerima');
  const petunjukDokumen = document.getElementById('petunjukDokumenPenerima');
  const dokumenPenerima = document.getElementById('dokumenPenerima');
  const inputNikDemo = document.getElementById('nikDemo');
  const inputTanggalLahir = document.getElementById('tanggalLahir');
  const inputNikTerverifikasi = document.getElementById('nikTerverifikasi');
  const tombolVerifikasiNikDemo = document.getElementById('btnVerifikasiNikDemo');
  const statusNikDemo = document.getElementById('statusNikDemo');
  const formDaftar = document.getElementById('formDaftar');
  let nikSedangTerverifikasi = '';
  const dokumenPerJenis = {
    keluarga_kurang_mampu: {
      label: 'Surat Keterangan Tidak Mampu (SKTM) dari RT/RW atau kelurahan.',
      petunjuk: 'Unggah JPG, PNG, atau PDF, maksimal 2 MB.',
    },
    panti_yayasan: {
      label: 'Bukti legalitas atau izin operasional panti/yayasan.',
      petunjuk: 'Jika ada beberapa dokumen, gabungkan menjadi satu PDF. Maksimal 2 MB.',
    },
    korban_bencana: {
      label: 'Surat keterangan terdampak bencana dari RT/RW, kelurahan, atau posko/BPBD.',
      petunjuk: 'Unggah JPG, PNG, atau PDF, maksimal 2 MB.',
    },
    pelajar: {
      label: 'Kartu pelajar/mahasiswa dan Surat Keterangan Tidak Mampu (SKTM).',
      petunjuk: 'Wajib memuat kedua dokumen dalam satu PDF, maksimal 2 MB.',
    },
  };
  const perbaruiDokumen = () => {
    const dokumen = dokumenPerJenis[jenisPenerima.value];
    labelDokumen.textContent = dokumen?.label || 'Pilih jenis penerima untuk melihat dokumen yang perlu disiapkan.';
    petunjukDokumen.textContent = dokumen?.petunjuk || 'JPG, PNG, atau PDF, maksimal 2 MB. Jika ada beberapa halaman, gabungkan menjadi satu PDF.';
  };
  const perbaruiPilihanPanti = () => {
    const penerima = document.querySelector('input[name=role]:checked').value === 'penerima';
    const panti = penerima && jenisPenerima.value === 'panti_yayasan';
    const lainnya = panti && lembagaPanti.value === 'lainnya';
    boxPanti.classList.toggle('hidden', !panti);
    boxPantiLainnya.classList.toggle('hidden', !lainnya);
    lembagaPanti.required = panti;
    namaPantiLainnya.required = lainnya;
  };
  jenisPenerima.addEventListener('change', () => {
    perbaruiDokumen();
    perbaruiPilihanPanti();
  });
  lembagaPanti.addEventListener('change', perbaruiPilihanPanti);
  perbaruiDokumen();
  perbaruiPilihanPanti();

  const cek = () => {
    const penerima = document.querySelector('input[name=role]:checked').value === 'penerima';
    box.classList.toggle('hidden', !penerima);
    jenisPenerima.required = penerima;
    dokumenPenerima.required = penerima;
    perbaruiPilihanPanti();
  };
  document.querySelectorAll('input[name=role]').forEach(r => r.addEventListener('change', () => {
    cek();
    document.getElementById('kecamatan').value = '';
    document.getElementById('kecamatan').dispatchEvent(new Event('change'));
  }));
  cek();

  inputNikDemo.addEventListener('input', () => {
    if (inputNikDemo.value !== nikSedangTerverifikasi) {
      nikSedangTerverifikasi = '';
      inputNikTerverifikasi.value = '';
      statusNikDemo.textContent = 'NIK belum diverifikasi.';
    }
  });

  formDaftar.addEventListener('submit', event => {
    if (!nikSedangTerverifikasi || inputNikTerverifikasi.value !== inputNikDemo.value) {
      event.preventDefault();
      statusNikDemo.textContent = 'Verifikasi NIK wajib dilakukan sebelum mendaftar.';
      statusNikDemo.classList.add('text-red-600');
      inputNikDemo.focus();
      return;
    }

    const [tahun, bulan, hari] = inputTanggalLahir.value.split('-');
    let hariNik = Number(inputNikDemo.value.slice(6, 8));
    if (hariNik > 40) hariNik -= 40;
    const cocokDenganNik = hariNik >= 1 && hariNik <= 31
      && String(hariNik).padStart(2, '0') === hari
      && inputNikDemo.value.slice(8, 10) === bulan
      && inputNikDemo.value.slice(10, 12) === tahun.slice(-2);
    if (!inputTanggalLahir.value || !cocokDenganNik) {
      event.preventDefault();
      statusNikDemo.textContent = 'Tanggal lahir harus sesuai dengan tanggal pada NIK.';
      statusNikDemo.classList.add('text-red-600');
      inputTanggalLahir.focus();
    }
  });

  tombolVerifikasiNikDemo.addEventListener('click', async () => {
    tombolVerifikasiNikDemo.disabled = true;
    statusNikDemo.textContent = 'Memeriksa data NIK...';
    try {
      const respons = await fetch('{{ route('daftar.verifikasi-nik-demo', [], false) }}?nik=' + encodeURIComponent(inputNikDemo.value), {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin',
      });
      const data = await respons.json();
      if (!respons.ok) throw new Error(data.message || 'NIK tidak dapat diverifikasi.');

      nikSedangTerverifikasi = inputNikDemo.value;
      inputNikTerverifikasi.value = inputNikDemo.value;
      document.querySelector('input[name=name]').value = data.nama;
      inputTanggalLahir.value = data.tanggal_lahir || '';
      document.getElementById('alamat').value = data.alamat;
      const kecamatan = document.getElementById('kecamatan');
      const desaKelurahan = document.getElementById('desaKelurahan');
      kecamatan.value = data.kecamatan;
      kecamatan.dispatchEvent(new Event('change', { bubbles: true }));
      desaKelurahan.value = data.desa_kelurahan;
      statusNikDemo.textContent = 'Data NIK terverifikasi dan telah diisikan ke formulir.';
    } catch (error) {
      statusNikDemo.textContent = error.message || 'Terjadi kesalahan saat memeriksa NIK.';
    } finally {
      tombolVerifikasiNikDemo.disabled = false;
    }
  });

  document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;

      const tampil = input.type === 'password';
      input.type = tampil ? 'text' : 'password';
      button.textContent = tampil ? 'Sembunyikan' : 'Lihat';
      button.setAttribute('aria-pressed', String(tampil));
      button.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Lihat password');
    });
  });

</script>
@include('partials.peta-pilih', ['lat0' => old('latitude'), 'lng0' => old('longitude')])
@include('partials.tombol-tema', ['melayang' => true])
</body>
</html>
