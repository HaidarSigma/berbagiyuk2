@extends('auth.layout')
@section('judul', 'Verifikasi Penerima')
@section('head')
  <style>
    html.dark body { background-color: #111827; background-image: linear-gradient(135deg, #111827 0%, #172554 100%); }
    html.dark .bg-white { background-color: #111a2c !important; }
    html.dark .text-gray-900, html.dark .text-gray-600, html.dark .text-gray-500 { color: #e5e7eb !important; }
    html.dark .border-gray-200 { border-color: #263249 !important; }
    #bingkaiKamera { position: relative; width: 100%; aspect-ratio: 4 / 3; overflow: hidden; border-radius: 1rem; background: #111827; }
    #videoVerifikasi, #canvasVerifikasi { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; }
    #videoVerifikasi.wajah { transform: scaleX(-1); }
    .panduan-posisi { position: absolute; z-index: 1; pointer-events: none; border: 2px dashed #86efac; background: rgba(22, 101, 52, .12); box-shadow: 0 0 0 999px rgba(0, 0, 0, .18); }
    #panduanWajah { top: 9%; left: 8%; width: 32%; height: 72%; border-radius: 50%; }
    #panduanKartu { right: 8%; bottom: 12%; width: 48%; height: 30%; border-radius: .6rem; }
    #panduanKartu.ktp { top: 22%; right: 9%; bottom: auto; left: 9%; width: 82%; height: 56%; }
    .label-panduan { position: absolute; bottom: calc(100% + .25rem); left: 0; padding: .15rem .4rem; border-radius: .3rem; background: rgba(17, 24, 39, .85); color: white; font-size: .7rem; white-space: nowrap; }
  </style>
@endsection
@section('isi')
  <div class="w-full max-w-xl space-y-4 rounded-2xl bg-white p-5 shadow-sm">
    <div>
      <p class="text-sm font-semibold text-green-700">Langkah verifikasi penerima</p>
      <h1 class="mt-1 text-2xl font-bold text-gray-900">Kirim dua foto verifikasi</h1>
      <p class="mt-2 text-sm leading-relaxed text-gray-600">Foto KTP saja agar tulisannya terbaca, lalu foto wajah sambil memegang KTP untuk mencocokkan identitas.</p>
    </div>

    @if ($errors->any())
      <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif

    <div class="grid grid-cols-2 gap-2">
      <button id="pilihKtp" type="button" aria-pressed="true" class="rounded-lg border-2 border-green-700 bg-green-50 p-3 text-left text-sm">
        <span class="block font-bold">1. Foto KTP</span><span id="statusKtp" class="mt-1 block text-xs text-gray-600">Belum diambil</span>
        <img id="previewKtp" alt="Pratinjau foto KTP" class="mt-2 hidden h-20 w-full rounded-md bg-gray-100 object-contain">
      </button>
      <button id="pilihWajah" type="button" aria-pressed="false" class="rounded-lg border border-gray-200 p-3 text-left text-sm">
        <span class="block font-bold">2. Wajah + KTP</span><span id="statusWajah" class="mt-1 block text-xs text-gray-600">Belum diambil</span>
        <img id="previewWajah" alt="Pratinjau foto wajah bersama KTP" class="mt-2 hidden h-20 w-full rounded-md bg-gray-100 object-contain">
      </button>
    </div>

    <p id="statusKamera" class="text-sm text-gray-600" role="status" aria-live="polite">Pilih langkah, lalu nyalakan kamera.</p>
    <div id="bingkaiKamera">
      <video id="videoVerifikasi" class="hidden" autoplay playsinline muted></video>
      <canvas id="canvasVerifikasi" class="hidden"></canvas>
      <div id="panduanWajah" class="panduan-posisi hidden" aria-hidden="true"><span class="label-panduan">Wajah</span></div>
      <div id="panduanKartu" class="panduan-posisi ktp" aria-hidden="true"><span class="label-panduan">Letakkan KTP di dalam bingkai</span></div>
    </div>

    <form id="formVerifikasi" method="POST" action="{{ route('penerima.verifikasi-foto.simpan') }}" enctype="multipart/form-data" class="space-y-3">
      @csrf
      <input id="fotoKtp" type="file" name="foto_ktp_verifikasi" accept="image/jpeg,image/png" capture="environment" class="sr-only">
      <input id="fotoWajah" type="file" name="foto_verifikasi" accept="image/jpeg,image/png" capture="user" class="sr-only">
      <div class="grid grid-cols-2 gap-2">
        <label for="fotoKtp" class="cursor-pointer rounded-lg border border-green-200 px-3 py-2 text-center text-xs font-semibold text-green-800 hover:bg-green-50">Pilih / ambil foto KTP</label>
        <label for="fotoWajah" class="cursor-pointer rounded-lg border border-green-200 px-3 py-2 text-center text-xs font-semibold text-green-800 hover:bg-green-50">Pilih / ambil foto wajah</label>
      </div>
      <button id="nyalakanKamera" type="button" class="w-full rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">Nyalakan Kamera</button>
      <button id="ambilFoto" type="button" class="hidden w-full rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800">Ambil Foto KTP</button>
      <button id="ulangiFoto" type="button" class="hidden w-full rounded-lg bg-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-800 hover:bg-gray-300">Ulangi Foto</button>
      <button id="kirimFoto" type="submit" disabled class="w-full rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900 disabled:cursor-not-allowed disabled:opacity-50">Kirim Dua Foto Verifikasi</button>
    </form>

    <p class="text-xs leading-relaxed text-gray-500">Pastikan seluruh tulisan KTP terbaca. Foto hanya dapat dilihat admin dan akan dihapus setelah keputusan verifikasi.</p>
    <form method="POST" action="/keluar">
      @csrf
      <button type="submit" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Keluar</button>
    </form>
  </div>

  <script nonce="{{ $cspNonce ?? '' }}">
    const video = document.getElementById('videoVerifikasi');
    const canvas = document.getElementById('canvasVerifikasi');
    const statusKamera = document.getElementById('statusKamera');
    const tombolNyalakan = document.getElementById('nyalakanKamera');
    const tombolAmbil = document.getElementById('ambilFoto');
    const tombolUlangi = document.getElementById('ulangiFoto');
    const tombolKirim = document.getElementById('kirimFoto');
    const panduanWajah = document.getElementById('panduanWajah');
    const panduanKartu = document.getElementById('panduanKartu');
    const pilihKtp = document.getElementById('pilihKtp');
    const pilihWajah = document.getElementById('pilihWajah');
    const fileKtp = document.getElementById('fotoKtp');
    const fileWajah = document.getElementById('fotoWajah');
    let stream = null;
    let tahap = 'ktp';
    let urlKtp = null;
    let urlWajah = null;

    function hentikanKamera() {
      if (stream) stream.getTracks().forEach(track => track.stop());
      stream = null;
      video.srcObject = null;
    }

    function perbaruiTampilanTahap() {
      const sedangWajah = tahap === 'wajah';
      pilihKtp.setAttribute('aria-pressed', String(!sedangWajah));
      pilihWajah.setAttribute('aria-pressed', String(sedangWajah));
      pilihKtp.className = `rounded-lg border-2 p-3 text-left text-sm ${sedangWajah ? 'border-gray-200' : 'border-green-700 bg-green-50'}`;
      pilihWajah.className = `rounded-lg border-2 p-3 text-left text-sm ${sedangWajah ? 'border-green-700 bg-green-50' : 'border-gray-200'}`;
      panduanWajah.classList.toggle('hidden', !sedangWajah);
      panduanKartu.classList.toggle('ktp', !sedangWajah);
      video.classList.toggle('wajah', sedangWajah);
      tombolAmbil.textContent = sedangWajah ? 'Ambil Foto Wajah + KTP' : 'Ambil Foto KTP';
      tombolNyalakan.textContent = sedangWajah ? 'Nyalakan Kamera Depan' : 'Nyalakan Kamera untuk Foto KTP';
      const sudahAda = sedangWajah ? Boolean(fileWajah.files.length) : Boolean(fileKtp.files.length);
      statusKamera.textContent = sudahAda
        ? 'Foto untuk langkah ini sudah diambil. Kamu bisa mengulanginya atau memilih langkah lain.'
        : (sedangWajah ? 'Posisikan wajah dan KTP agar keduanya terlihat jelas.' : 'Dekatkan KTP dan pastikan seluruh tulisan terbaca.');
      tombolNyalakan.classList.remove('hidden');
      tombolAmbil.classList.add('hidden');
      tombolUlangi.classList.add('hidden');
      video.classList.add('hidden');
      canvas.classList.add('hidden');
      hentikanKamera();
    }

    function perbaruiKelengkapan() {
      const adaKtp = Boolean(fileKtp.files.length);
      const adaWajah = Boolean(fileWajah.files.length);
      document.getElementById('statusKtp').textContent = adaKtp ? 'Foto sudah diambil' : 'Belum diambil';
      document.getElementById('statusWajah').textContent = adaWajah ? 'Foto sudah diambil' : 'Belum diambil';
      tombolKirim.disabled = !(adaKtp && adaWajah);
    }

    function perbaruiPratinjau(input, jenis) {
      const file = input.files[0];
      if (!file) return;
      const preview = document.getElementById(jenis === 'ktp' ? 'previewKtp' : 'previewWajah');
      const urlLama = jenis === 'ktp' ? urlKtp : urlWajah;
      if (urlLama) URL.revokeObjectURL(urlLama);
      const urlBaru = URL.createObjectURL(file);
      if (jenis === 'ktp') urlKtp = urlBaru; else urlWajah = urlBaru;
      preview.src = urlBaru;
      preview.classList.remove('hidden');
      perbaruiKelengkapan();
    }

    function blobDariCanvas(canvas, kualitas) {
      return new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('Foto gagal diproses.')), 'image/jpeg', kualitas));
    }

    async function kecilkanFoto(file, nama) {
      const sumber = URL.createObjectURL(file);
      try {
        const gambar = new Image();
        gambar.src = sumber;
        await gambar.decode();
        const skala = Math.min(1, 1600 / Math.max(gambar.naturalWidth, gambar.naturalHeight));
        const hasil = document.createElement('canvas');
        hasil.width = Math.round(gambar.naturalWidth * skala);
        hasil.height = Math.round(gambar.naturalHeight * skala);
        hasil.getContext('2d').drawImage(gambar, 0, 0, hasil.width, hasil.height);
        let blob = await blobDariCanvas(hasil, .84);
        if (blob.size > 2.8 * 1024 * 1024) {
          const skalaKecil = Math.min(1, 1280 / Math.max(hasil.width, hasil.height));
          const lebihKecil = document.createElement('canvas');
          lebihKecil.width = Math.round(hasil.width * skalaKecil);
          lebihKecil.height = Math.round(hasil.height * skalaKecil);
          lebihKecil.getContext('2d').drawImage(hasil, 0, 0, lebihKecil.width, lebihKecil.height);
          blob = await blobDariCanvas(lebihKecil, .72);
        }
        return new File([blob], nama, { type: 'image/jpeg' });
      } finally {
        URL.revokeObjectURL(sumber);
      }
    }

    async function pilihFoto(input, jenis) {
      const fileAsli = input.files[0];
      if (!fileAsli) return;
      statusKamera.textContent = 'Menyiapkan foto agar ukuran unggahan sesuai...';
      tombolKirim.disabled = true;
      try {
        pasangFile(input, await kecilkanFoto(fileAsli, jenis === 'ktp' ? 'foto-ktp.jpg' : 'foto-wajah-ktp.jpg'));
        perbaruiPratinjau(input, jenis);
      } catch (error) {
        input.value = '';
        perbaruiKelengkapan();
        statusKamera.textContent = 'Foto tidak bisa dibaca. Pilih gambar JPG atau PNG lain.';
      }
    }

    fileKtp.addEventListener('change', () => pilihFoto(fileKtp, 'ktp'));
    fileWajah.addEventListener('change', () => pilihFoto(fileWajah, 'wajah'));

    async function nyalakanKamera() {
      if (!navigator.mediaDevices?.getUserMedia) {
        statusKamera.textContent = 'Browser tidak mendukung kamera. Buka halaman melalui localhost atau koneksi HTTPS.';
        return;
      }
      tombolNyalakan.disabled = true;
      statusKamera.textContent = 'Meminta akses kamera...';
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          audio: false,
          video: { facingMode: { ideal: tahap === 'ktp' ? 'environment' : 'user' }, width: { ideal: 1280 }, height: { ideal: 960 } },
        });
        video.srcObject = stream;
        await video.play();
        video.classList.remove('hidden');
        canvas.classList.add('hidden');
        tombolNyalakan.classList.add('hidden');
        tombolAmbil.classList.remove('hidden');
        panduanKartu.classList.remove('hidden');
        if (tahap === 'wajah') panduanWajah.classList.remove('hidden');
        statusKamera.textContent = tahap === 'ktp' ? 'Foto KTP dengan kamera belakang agar tulisan lebih jelas.' : 'Posisikan wajah dan KTP di dalam bingkai.';
      } catch (error) {
        tombolNyalakan.classList.remove('hidden');
        statusKamera.textContent = 'Kamera tidak dapat dibuka. Izinkan akses kamera lalu coba lagi.';
      } finally {
        tombolNyalakan.disabled = false;
      }
    }

    function pasangFile(input, file) {
      const transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;
    }

    pilihKtp.addEventListener('click', () => { tahap = 'ktp'; perbaruiTampilanTahap(); });
    pilihWajah.addEventListener('click', () => { tahap = 'wajah'; perbaruiTampilanTahap(); });
    tombolNyalakan.addEventListener('click', nyalakanKamera);

    tombolAmbil.addEventListener('click', () => {
      if (!video.videoWidth || !video.videoHeight) {
        statusKamera.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
        return;
      }
      const skala = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
      canvas.width = Math.round(video.videoWidth * skala);
      canvas.height = Math.round(video.videoHeight * skala);
      const konteks = canvas.getContext('2d');
      // Pratinjau kamera depan dicerminkan untuk pengguna, tetapi berkas disimpan
      // tanpa pencerminan agar tulisan pada KTP tetap terbaca oleh admin.
      konteks.drawImage(video, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(blob => {
        if (!blob || !['image/jpeg', 'image/png'].includes(blob.type)) {
          statusKamera.textContent = 'Foto tidak berhasil diambil. Silakan coba lagi.';
          return;
        }
        const input = tahap === 'ktp' ? fileKtp : fileWajah;
        const file = new File([blob], tahap === 'ktp' ? 'foto-ktp.jpg' : 'foto-wajah-ktp.jpg', { type: blob.type });
        pasangFile(input, file);
        perbaruiPratinjau(input, tahap);
        canvas.classList.remove('hidden');
        video.classList.add('hidden');
        panduanKartu.classList.add('hidden');
        panduanWajah.classList.add('hidden');
        tombolAmbil.classList.add('hidden');
        tombolUlangi.classList.remove('hidden');
        hentikanKamera();
        statusKamera.textContent = tahap === 'ktp' ? 'Periksa foto KTP. Pastikan tulisan terbaca.' : 'Periksa foto wajah bersama KTP.';
      }, 'image/jpeg', .84);
    });

    tombolUlangi.addEventListener('click', () => {
      const input = tahap === 'ktp' ? fileKtp : fileWajah;
      const preview = document.getElementById(tahap === 'ktp' ? 'previewKtp' : 'previewWajah');
      if (tahap === 'ktp' && urlKtp) URL.revokeObjectURL(urlKtp);
      if (tahap === 'wajah' && urlWajah) URL.revokeObjectURL(urlWajah);
      if (tahap === 'ktp') urlKtp = null; else urlWajah = null;
      preview.removeAttribute('src');
      preview.classList.add('hidden');
      input.value = '';
      perbaruiKelengkapan();
      nyalakanKamera();
    });

    document.getElementById('formVerifikasi').addEventListener('submit', event => {
      if (!fileKtp.files.length || !fileWajah.files.length) {
        event.preventDefault();
        statusKamera.textContent = 'Ambil kedua foto sebelum mengirim.';
      }
    });
    window.addEventListener('beforeunload', hentikanKamera);
    perbaruiKelengkapan();
  </script>
@endsection
