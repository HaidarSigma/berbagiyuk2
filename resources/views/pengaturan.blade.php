@extends('layouts.situs')
@section('judul', 'Pengaturan - BerbagiYuk')
@section('isi')
  @php
    $punyaLokasi = in_array($u->role, ['donatur', 'penerima']);
    $ok = fn ($b) => session('bagian') === $b ? session('status') : null;
    $bagianFlash = session('bagian');
    $tabTersedia = ['profil', 'keamanan', 'sesi'];
    if (in_array($u->role, ['donatur', 'penerima'], true)) $tabTersedia[] = 'akun';
    $tabAktif = match ($bagianFlash) {
      'foto', 'profil' => 'profil',
      'password', 'pin' => 'keamanan',
      'sesi' => 'sesi',
      'hapus' => 'akun',
      default => request('bagian', 'profil'),
    };
    if (! in_array($tabAktif, $tabTersedia, true)) $tabAktif = 'profil';
  @endphp

  <style>
    #previewFotoPengaturan {
      position: relative;
      width: min(100%, 12rem);
      aspect-ratio: 1;
      flex: 0 0 auto;
      overflow: hidden;
      border: 1px solid #d1d5db;
      border-radius: 1rem;
      background: #e5e7eb;
    }
    html.dark #previewFotoPengaturan {
      border-color: #263249;
      background: #182339;
    }
    #videoProfilPengaturan,
    #canvasProfilPengaturan {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    #videoProfilPengaturan {
      transform: scaleX(-1);
    }
    #placeholderFotoPengaturan {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #6b7280;
      font-size: 0.875rem;
      text-align: center;
      pointer-events: none;
    }
    #placeholderFotoPengaturan.hidden {
      display: none;
    }
    .panduan-wajah-profil {
      position: absolute;
      inset: 0;
      z-index: 20;
      display: none;
      align-items: center;
      justify-content: center;
      pointer-events: none;
    }
    #previewFotoPengaturan.kamera-aktif .panduan-wajah-profil {
      display: flex;
    }
    .bingkai-wajah-profil {
      width: 68%;
      height: 78%;
      border: 3px solid #22c55e;
      border-radius: 50%;
      box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.2);
    }
  </style>

  <div class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-2xl border border-white/70 bg-white/80 p-5 shadow-sm backdrop-blur sm:p-6">
      <h1 class="text-2xl font-extrabold">Pengaturan</h1>
      <nav class="mt-4 mb-2 by-tab-rail" data-tab-rail="pengaturan" aria-label="Bagian pengaturan">
        <span class="by-tab-hover" aria-hidden="true"></span>
        <span class="by-tab-indikator" aria-hidden="true"></span>
        @foreach ([['profil', 'Profil'], ['keamanan', 'Keamanan'], ['sesi', 'Sesi & perangkat'], ['akun', 'Akun']] as [$key, $label])
          @if (in_array($key, $tabTersedia, true))
            <a href="/pengaturan?bagian={{ $key }}" @if ($tabAktif === $key) aria-current="page" @endif class="by-tab-link {{ $tabAktif === $key ? 'is-active' : '' }}">{{ $label }}</a>
          @endif
        @endforeach
      </nav>
      <p class="text-sm text-gray-500">{{ $u->email }} · {{ ucfirst($u->role) }}</p>
    </div>

    @if ($tabAktif === 'profil')
    <section class="space-y-5" aria-label="Pengaturan profil">
    {{-- Foto profil --}}
<div class="bg-white rounded-2xl shadow-sm p-6 space-y-3">
  <h2 class="font-extrabold">Foto Profil</h2>
  @if ($ok('foto')) <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ $ok('foto') }}</div> @endif
  @foreach ($errors->foto->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

  <div class="flex items-start gap-4">
    @if ($u->foto_profil)
      <button type="button" class="rounded-full focus:outline-none focus:ring-2 focus:ring-green-700 focus:ring-offset-2" aria-label="Perbesar foto profil" onclick="document.getElementById('fotoProfilBesar').showModal()">
        <img src="{{ \App\Support\Gambar::url($u->foto_profil) }}" class="w-20 h-20 rounded-full object-cover border" alt="Foto profil">
      </button>
    @else
      <div class="w-20 h-20 rounded-full bg-green-800 text-white flex items-center justify-center text-3xl font-bold">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
    @endif

    <form id="formUnggahFoto" method="POST" action="/pengaturan/foto?bagian=profil" enctype="multipart/form-data" class="min-w-0 flex-1 space-y-2">
      @csrf
      <label for="fotoProfilPengaturan" class="block text-xs font-semibold text-gray-600">Pilih dari perangkat</label>
      <input id="fotoProfilPengaturan" type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="inline-block max-w-full text-sm" required>
      <p class="text-xs text-gray-500">JPG, PNG, atau WEBP, maksimal 2 MB. Foto berbentuk persegi hasilnya paling rapi.</p>
      <button type="button" id="bukaKameraProfil" class="inline-flex items-center gap-2 rounded-lg border border-green-800 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-50 dark:border-green-500 dark:text-green-400 dark:hover:bg-green-900/20">
        <x-ikon nama="video" class="h-4 w-4" />
        Ambil dengan Kamera
      </button>
      <div id="panelKameraProfil" class="hidden space-y-2">
        <div id="previewFotoPengaturan">
          <video id="videoProfilPengaturan" class="hidden" autoplay muted playsinline></video>
          <canvas id="canvasProfilPengaturan" class="hidden"></canvas>
          <div class="panduan-wajah-profil" aria-hidden="true">
            <div class="bingkai-wajah-profil"></div>
          </div>
          <div id="placeholderFotoPengaturan">Nyalakan kamera untuk mulai</div>
        </div>
        <p class="text-xs text-gray-500">Posisikan wajah di dalam bingkai, lalu ambil foto.</p>
        <div class="flex flex-wrap gap-2">
          <button type="button" id="nyalakanKameraProfil" class="rounded-lg bg-green-700 px-3 py-2 text-sm font-semibold text-white hover:bg-green-800">Nyalakan Kamera</button>
          <button type="button" id="kameraPerangkatProfil" class="hidden rounded-lg border border-green-800 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-50 dark:border-green-500 dark:text-green-400 dark:hover:bg-green-900/20">Buka kamera perangkat</button>
          <button type="button" id="ambilFotoProfil" class="hidden rounded-lg bg-green-700 px-3 py-2 text-sm font-semibold text-white hover:bg-green-800">Ambil Foto</button>
          <button type="button" id="ulangiFotoProfil" class="hidden rounded-lg bg-gray-200 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600">Ulangi Foto</button>
          <button type="button" id="tutupKameraProfil" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">Tutup</button>
        </div>
      </div>
      <button type="submit" name="submit_foto" value="1" class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Unggah Foto</button>
    </form>
  </div>

  @if ($u->foto_profil)
    <form method="POST" action="/pengaturan/foto/hapus?bagian=profil" data-konfirmasi="Hapus foto profil?">@csrf
      <button class="text-sm text-red-600">Hapus foto</button>
    </form>
    <dialog id="fotoProfilBesar" class="m-auto max-h-[90vh] max-w-[90vw] rounded-2xl bg-transparent p-0 backdrop:bg-black/75" aria-label="Foto profil ukuran besar" onclick="if (event.target === this) this.close()">
      <div class="relative">
        <button type="button" class="foto-profil-tutup absolute right-2 top-2 px-2 py-1" aria-label="Tutup foto" onclick="document.getElementById('fotoProfilBesar').close()">×</button>
        <img src="{{ \App\Support\Gambar::url($u->foto_profil) }}" class="max-h-[85vh] max-w-[90vw] rounded-2xl object-contain" alt="Foto profil ukuran besar">
      </div>
    </dialog>
  @endif
</div>

<script nonce="{{ $cspNonce ?? '' }}">
  const inputFotoProfil = document.getElementById('fotoProfilPengaturan');
  const panelKameraProfil = document.getElementById('panelKameraProfil');
  const previewFotoPengaturan = document.getElementById('previewFotoPengaturan');
  const videoProfilPengaturan = document.getElementById('videoProfilPengaturan');
  const canvasProfilPengaturan = document.getElementById('canvasProfilPengaturan');
  const placeholderFotoPengaturan = document.getElementById('placeholderFotoPengaturan');
  const bukaKameraProfil = document.getElementById('bukaKameraProfil');
  const nyalakanKameraProfil = document.getElementById('nyalakanKameraProfil');
  const kameraPerangkatProfil = document.getElementById('kameraPerangkatProfil');
  const ambilFotoProfil = document.getElementById('ambilFotoProfil');
  const ulangiFotoProfil = document.getElementById('ulangiFotoProfil');
  const tutupKameraProfil = document.getElementById('tutupKameraProfil');
  let streamKameraProfil = null;

  function hentikanKameraProfil() {
    if (streamKameraProfil) {
      streamKameraProfil.getTracks().forEach(track => track.stop());
      streamKameraProfil = null;
    }
    videoProfilPengaturan.srcObject = null;
  }

  async function nyalakanKameraFotoProfil() {
    hentikanKameraProfil();
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
      placeholderFotoPengaturan.textContent = 'Kamera langsung tidak tersedia di browser ini. Gunakan kamera perangkat.';
      placeholderFotoPengaturan.classList.remove('hidden');
      kameraPerangkatProfil.classList.remove('hidden');
      nyalakanKameraProfil.classList.remove('hidden');
      return;
    }

    try {
      try {
        streamKameraProfil = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: { ideal: 'user' }, width: { ideal: 1280 }, height: { ideal: 720 } },
          audio: false
        });
      } catch (error) {
        if (error.name !== 'OverconstrainedError' && error.name !== 'ConstraintNotSatisfiedError') throw error;
        streamKameraProfil = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
      }
      videoProfilPengaturan.srcObject = streamKameraProfil;
      await videoProfilPengaturan.play();
      placeholderFotoPengaturan.classList.add('hidden');
      videoProfilPengaturan.classList.remove('hidden');
      canvasProfilPengaturan.classList.add('hidden');
      previewFotoPengaturan.classList.add('kamera-aktif');
      nyalakanKameraProfil.classList.add('hidden');
      kameraPerangkatProfil.classList.add('hidden');
      ambilFotoProfil.classList.remove('hidden');
      ulangiFotoProfil.classList.add('hidden');
    } catch (error) {
      hentikanKameraProfil();
      videoProfilPengaturan.classList.add('hidden');
      canvasProfilPengaturan.classList.add('hidden');
      previewFotoPengaturan.classList.remove('kamera-aktif');
      const pesanKamera = error.name === 'NotAllowedError' || error.name === 'SecurityError'
        ? 'Izin kamera belum diberikan. Izinkan kamera untuk situs ini, atau gunakan kamera perangkat.'
        : error.name === 'NotFoundError'
          ? 'Kamera tidak ditemukan. Kamu bisa memilih foto dari perangkat.'
          : error.name === 'NotReadableError'
            ? 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu atau gunakan kamera perangkat.'
            : 'Kamera langsung tidak bisa dibuka. Coba lagi atau gunakan kamera perangkat.';
      placeholderFotoPengaturan.textContent = pesanKamera;
      placeholderFotoPengaturan.classList.remove('hidden');
      nyalakanKameraProfil.classList.remove('hidden');
      kameraPerangkatProfil.classList.remove('hidden');
      ambilFotoProfil.classList.add('hidden');
    }
  }

  kameraPerangkatProfil.addEventListener('click', () => {
    inputFotoProfil.setAttribute('capture', 'user');
    inputFotoProfil.click();
  });

  inputFotoProfil.addEventListener('cancel', () => inputFotoProfil.removeAttribute('capture'));

  bukaKameraProfil.addEventListener('click', async () => {
    panelKameraProfil.classList.remove('hidden');
    bukaKameraProfil.classList.add('hidden');
    await nyalakanKameraFotoProfil();
  });

  nyalakanKameraProfil.addEventListener('click', nyalakanKameraFotoProfil);

  ambilFotoProfil.addEventListener('click', () => {
    const lebar = videoProfilPengaturan.videoWidth;
    const tinggi = videoProfilPengaturan.videoHeight;
    if (!lebar || !tinggi) {
      alert('Kamera belum siap. Tunggu sebentar lalu coba lagi.');
      return;
    }

    const sisi = Math.min(lebar, tinggi);
    const x = (lebar - sisi) / 2;
    const y = (tinggi - sisi) / 2;
    const konteks = canvasProfilPengaturan.getContext('2d');
    canvasProfilPengaturan.width = sisi;
    canvasProfilPengaturan.height = sisi;
    konteks.translate(sisi, 0);
    konteks.scale(-1, 1);
    konteks.drawImage(videoProfilPengaturan, x, y, sisi, sisi, 0, 0, sisi, sisi);

    canvasProfilPengaturan.toBlob(blob => {
      if (!blob) {
        alert('Foto tidak berhasil diambil. Silakan coba lagi.');
        return;
      }

      const file = new File([blob], 'foto-profil.jpg', { type: 'image/jpeg' });
      const transfer = new DataTransfer();
      transfer.items.add(file);
      inputFotoProfil.files = transfer.files;

      videoProfilPengaturan.classList.add('hidden');
      canvasProfilPengaturan.classList.remove('hidden');
      hentikanKameraProfil();
      nyalakanKameraProfil.classList.add('hidden');
      ambilFotoProfil.classList.add('hidden');
      ulangiFotoProfil.classList.remove('hidden');
    }, 'image/jpeg');
  });

  ulangiFotoProfil.addEventListener('click', async () => {
    inputFotoProfil.value = '';
    canvasProfilPengaturan.classList.add('hidden');
    videoProfilPengaturan.classList.remove('hidden');
    previewFotoPengaturan.classList.add('kamera-aktif');
    nyalakanKameraProfil.classList.remove('hidden');
    ulangiFotoProfil.classList.add('hidden');
    await nyalakanKameraFotoProfil();
  });

  tutupKameraProfil.addEventListener('click', () => {
    hentikanKameraProfil();
    panelKameraProfil.classList.add('hidden');
    bukaKameraProfil.classList.remove('hidden');
    previewFotoPengaturan.classList.remove('kamera-aktif');
    videoProfilPengaturan.classList.add('hidden');
    canvasProfilPengaturan.classList.add('hidden');
    placeholderFotoPengaturan.classList.remove('hidden');
    nyalakanKameraProfil.classList.remove('hidden');
    ambilFotoProfil.classList.add('hidden');
    ulangiFotoProfil.classList.add('hidden');
    kameraPerangkatProfil.classList.add('hidden');
  });

  inputFotoProfil.addEventListener('change', () => {
    inputFotoProfil.removeAttribute('capture');
    if (!inputFotoProfil.files.length) return;
    hentikanKameraProfil();
    panelKameraProfil.classList.add('hidden');
    bukaKameraProfil.classList.remove('hidden');
  });

  window.addEventListener('beforeunload', hentikanKameraProfil);
</script>

    {{-- Profil --}}
    <form method="POST" action="/pengaturan/profil?bagian=profil" class="bg-white rounded-2xl shadow-sm p-6 space-y-3">
      @csrf
      <h2 class="font-extrabold">Profil</h2>
      @if ($ok('profil')) <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ $ok('profil') }}</div> @endif
      @foreach ($errors->profil->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

      <input name="name" value="{{ old('name', $u->name) }}" placeholder="Nama lengkap" class="w-full border rounded-lg px-3 py-2" required>
      <input name="no_hp" value="{{ old('no_hp', $u->no_hp) }}" placeholder="No. HP" class="w-full border rounded-lg px-3 py-2" required>

      @if ($punyaLokasi)
        @include('partials.pilih-wilayah')
        <label for="alamat" class="block text-sm font-semibold text-gray-700">Alamat jalan dan RT/RW</label>
        <textarea id="alamat" name="alamat" rows="2" placeholder="Contoh: Dukuh ..., RT 01/RW 02" class="w-full border rounded-lg px-3 py-2" required>{{ old('alamat', $alamatJalan) }}</textarea>
        <div>
          <p id="status-peta-wilayah" class="text-sm text-gray-600 mb-1" aria-live="polite">Peta akan diarahkan ke desa dan kecamatan yang dipilih. Klik titik baru jika alamatmu berubah.</p>
          <div id="map" class="h-56 rounded-lg z-0"></div>
          <input type="hidden" name="latitude" id="lat" value="{{ old('latitude', $u->latitude) }}">
          <input type="hidden" name="longitude" id="lng" value="{{ old('longitude', $u->longitude) }}">
        </div>
      @endif

      <button class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Simpan Profil</button>
    </form>

    @if ($punyaLokasi)
      <link rel="stylesheet" href="{{ asset("vendor/leaflet/leaflet.css") }}">
      <script src="{{ asset("vendor/leaflet/leaflet.js") }}"></script>
      @include('partials.peta-pilih', ['lat0' => old('latitude', $u->latitude), 'lng0' => old('longitude', $u->longitude)])
    @endif
    </section>
    @endif

    @if ($tabAktif === 'keamanan')
    <section class="space-y-5" aria-label="Pengaturan keamanan">

    {{-- Ganti password --}}
    <form method="POST" action="/pengaturan/password?bagian=keamanan" class="bg-white rounded-2xl shadow-sm p-6 space-y-3">
      @csrf
      <h2 class="font-extrabold">Ganti Password</h2>
      @php
        $berlaku = $u->passwordBerlakuSampai();
        $sisaHari = (int) now()->diffInDays($berlaku, false);
      @endphp
      <div class="rounded-2xl p-4 text-sm {{ $sisaHari <= 14 ? 'bg-yellow-50 text-yellow-800' : 'bg-green-50 text-green-800' }}">
        Password berlaku sampai <b>{{ $berlaku->locale('id')->translatedFormat('d F Y') }}</b> ({{ $sisaHari }} hari lagi).
        @if ($sisaHari <= 14) Segera ganti password. @endif
      </div>
      @if ($ok('password')) <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ $ok('password') }}</div> @endif
      @foreach ($errors->password->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

      <input type="password" name="password_lama" placeholder="Password lama" class="w-full border rounded-lg px-3 py-2" required>
      <input type="password" name="password" placeholder="Password baru (min. 12 karakter)" class="w-full border rounded-lg px-3 py-2" required>
      @include('partials.syarat-password')
      <input type="password" name="password_confirmation" placeholder="Ulangi password baru" class="w-full border rounded-lg px-3 py-2" required>

      <button class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Ganti Password</button>
    </form>

    {{-- Ganti PIN --}}
    <form method="POST" action="/pengaturan/pin?bagian=keamanan" class="bg-white rounded-2xl shadow-sm p-6 space-y-3">
      @csrf
      <h2 class="font-extrabold">Ganti PIN</h2>
      @if ($ok('pin')) <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ $ok('pin') }}</div> @endif
      @foreach ($errors->pin->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

      <x-pin-input name="pin_lama" label="PIN lama" />
      <x-pin-input name="pin" label="PIN baru (6 angka)" />
      <x-pin-input name="pin_confirmation" label="Ulangi PIN baru" />

      <button class="bg-green-800 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-green-900">Ganti PIN</button>
    </form>

    @if (in_array($u->role, ['admin', 'petugas']))
      <div class="bg-white rounded-2xl shadow-sm p-6 space-y-1">
        <h2 class="font-extrabold">Verifikasi 2 langkah</h2>
        <p class="text-sm text-gray-600">
          @if ($u->totp_aktif)
            <span class="inline-flex items-center gap-1 text-green-700 font-semibold"><x-ikon nama="cek" class="w-4 h-4" /> Aktif.</span> Kode pemulihan tersisa: {{ count((array) $u->totp_kode_pulih) }}.
            Kalau hampir habis atau HP hilang, hubungi atasan untuk pengaturan ulang.
          @else
            Belum aktif. <a href="/totp/aktifkan" class="text-green-800 font-semibold">Aktifkan sekarang →</a>
          @endif
        </p>
      </div>
    @endif
    </section>
    @endif

    @if ($tabAktif === 'sesi')
    <section aria-label="Sesi dan perangkat">
    @include('partials.keamanan-sesi')
    </section>
    @endif

    {{-- Hapus akun --}}

    @if ($tabAktif === 'akun')
    <section class="space-y-4" aria-label="Pengaturan akun">
    @if (in_array($u->role, ['donatur', 'penerima']))
      @php $halangan = $u->penghalangHapusAkun(); @endphp
      <details class="bg-white rounded-2xl shadow-sm border border-red-200" @if ($errors->hapus->any()) open @endif>
        <summary class="list-none cursor-pointer px-6 py-4 font-extrabold text-red-600">Hapus Akun</summary>
        <form method="POST" action="/pengaturan/hapus-akun?bagian=akun" class="px-6 pb-6 space-y-3"
              data-konfirmasi="Akun dan datamu akan dihapus permanen. Lanjutkan?">
          @csrf
          <div class="bg-red-50 text-red-700 text-sm rounded-lg p-3 space-y-1">
            <p class="font-semibold">Tindakan ini tidak bisa dibatalkan.</p>
            <p>Yang ikut terhapus: profil dan foto profil,
              @if ($u->role === 'donatur') semua barangmu beserta fotonya,
              @else surat keterangan dan semua permintaanmu, @endif
              dan akses masuk ke akun ini. Salinan data di berkas cadangan sistem dihapus otomatis setelah masa simpan cadangan habis.</p>
          </div>

          @if ($halangan)
            <div class="bg-yellow-50 text-yellow-800 text-sm rounded-lg p-3">{{ $halangan }}</div>
          @endif
          @foreach ($errors->hapus->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

          <input type="password" name="password_hapus" placeholder="Password" class="w-full border rounded-lg px-3 py-2" required>
          <x-pin-input name="pin_hapus" label="PIN 6 angka" />
          <input name="konfirmasi" placeholder="Ketik HAPUS untuk konfirmasi" class="w-full border rounded-lg px-3 py-2" autocomplete="off" required>

          <button class="bg-red-600 text-white rounded-lg px-5 py-2 text-sm font-semibold hover:bg-red-700 disabled:bg-gray-300" @disabled($halangan)>Hapus Akun Saya</button>
        </form>
      </details>
    @endif
    </section>
    @endif
  </div>
@endsection
