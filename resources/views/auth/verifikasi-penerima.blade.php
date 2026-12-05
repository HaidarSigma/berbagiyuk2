@extends('auth.layout')
@section('judul', 'Verifikasi Penerima')
@section('head')
  <style>
    html.dark body {
      background-color: #111827;
      background-image: linear-gradient(135deg, #111827 0%, #172554 100%);
    }
    html.dark .bg-white {
      background-color: #111a2c !important;
    }
    html.dark .text-gray-900,
    html.dark .text-gray-600,
    html.dark .text-gray-500 {
      color: #e5e7eb !important;
    }
    html.dark .border-gray-200 {
      border-color: #263249 !important;
    }
    html.dark .bg-gray-200 {
      background-color: #263249 !important;
      color: #e5e7eb !important;
    }
    #bingkaiKamera {
      position: relative;
      width: 100%;
      aspect-ratio: 4 / 3;
      overflow: hidden;
      border-radius: 1rem;
      background: #111827;
    }
    #videoVerifikasi,
    #canvasVerifikasi {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    #videoVerifikasi {
      transform: scaleX(-1);
    }
    .panduan-posisi {
      position: absolute;
      z-index: 1;
      pointer-events: none;
      border: 2px dashed #86efac;
      background: rgba(22, 101, 52, 0.12);
      box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.18);
    }
    #panduanWajah {
      top: 12%;
      left: 8%;
      width: 34%;
      height: 70%;
      border-radius: 50%;
    }
    #panduanKartu {
      right: 8%;
      bottom: 12%;
      width: 46%;
      height: 29%;
      border-radius: 0.6rem;
    }
    .label-panduan {
      position: absolute;
      bottom: calc(100% + 0.25rem);
      left: 0;
      padding: 0.15rem 0.4rem;
      border-radius: 0.3rem;
      background: rgba(17, 24, 39, 0.85);
      color: white;
      font-size: 0.7rem;
      white-space: nowrap;
    }
  </style>
@endsection
@section('isi')
  <div class="bg-white rounded-2xl shadow-sm p-5 w-full max-w-lg space-y-4">
    <div>
      <p class="text-sm font-semibold text-green-700">Langkah verifikasi penerima</p>
      <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ auth()->user()->status_penerima === 'ditolak' ? 'Perbarui foto verifikasi' : 'Foto wajah dan kartu identitas' }}</h1>
      <p class="mt-2 text-sm leading-relaxed text-gray-600">
        Ambil satu foto yang menampilkan wajah dan bagian depan kartu sekaligus. Sesuaikan wajah dan kartu dengan bingkai.
      </p>
    </div>

    @if ($errors->any())
      <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif
    <p id="statusKamera" class="text-sm text-gray-600" role="status" aria-live="polite">Nyalakan kamera untuk mulai.</p>

    <div id="bingkaiKamera">
      <video id="videoVerifikasi" class="hidden" autoplay playsinline muted></video>
      <canvas id="canvasVerifikasi" class="hidden"></canvas>
      <div id="panduanWajah" class="panduan-posisi hidden" aria-hidden="true">
        <span class="label-panduan">Wajah</span>
      </div>
      <div id="panduanKartu" class="panduan-posisi hidden" aria-hidden="true">
        <span class="label-panduan">Kartu identitas</span>
      </div>
    </div>

    <form method="POST" action="{{ route('penerima.verifikasi-foto.simpan') }}" enctype="multipart/form-data" class="space-y-3">
      @csrf
      <input id="fotoVerifikasi" type="file" name="foto_verifikasi" accept="image/jpeg,image/png" class="hidden">
      <button id="nyalakanKamera" type="button" class="w-full rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">
        Nyalakan Kamera
      </button>
      <div id="aksiKameraAktif" class="hidden grid grid-cols-2 gap-2">
        <button id="ambilFoto" type="button" class="rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800">
          Ambil Foto
        </button>
        <button id="ulangiFoto" type="button" class="hidden rounded-lg bg-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-800 hover:bg-gray-300">
          Ulangi Foto
        </button>
      </div>
      <button id="kirimFoto" type="submit" class="hidden w-full rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">
        {{ auth()->user()->status_penerima === 'ditolak' ? 'Simpan Foto Baru' : 'Kirim Foto untuk Verifikasi' }}
      </button>
    </form>

    <p class="text-xs leading-relaxed text-gray-500">Pastikan wajah dan seluruh bagian kartu terlihat jelas.</p>
    <form method="POST" action="/keluar">
      @csrf
      <button type="submit" class="w-full rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Keluar</button>
    </form>
  </div>

  <script nonce="{{ $cspNonce ?? '' }}">
    const video = document.getElementById('videoVerifikasi');
    const canvas = document.getElementById('canvasVerifikasi');
    const inputFoto = document.getElementById('fotoVerifikasi');
    const statusKamera = document.getElementById('statusKamera');
    const tombolNyalakan = document.getElementById('nyalakanKamera');
    const tombolAmbil = document.getElementById('ambilFoto');
    const tombolUlangi = document.getElementById('ulangiFoto');
    const tombolKirim = document.getElementById('kirimFoto');
    const aksiKamera = document.getElementById('aksiKameraAktif');
    const panduanWajah = document.getElementById('panduanWajah');
    const panduanKartu = document.getElementById('panduanKartu');
    let stream = null;

    function hentikanKamera() {
      if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
      }
      video.srcObject = null;
    }

    async function nyalakanKamera() {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        statusKamera.textContent = 'Browser ini tidak mendukung kamera. Buka halaman melalui localhost atau koneksi HTTPS.';
        return;
      }

      tombolNyalakan.disabled = true;
      statusKamera.textContent = 'Meminta akses kamera...';
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          audio: false,
          video: {
            facingMode: 'user',
            width: { ideal: 1280 },
            height: { ideal: 960 },
            aspectRatio: { ideal: 4 / 3 }
          }
        });
        video.srcObject = stream;
        await video.play();
        video.classList.remove('hidden');
        canvas.classList.add('hidden');
        panduanWajah.classList.remove('hidden');
        panduanKartu.classList.remove('hidden');
        tombolNyalakan.classList.add('hidden');
        aksiKamera.classList.remove('hidden');
        tombolAmbil.classList.remove('hidden');
        tombolUlangi.classList.add('hidden');
        tombolKirim.classList.add('hidden');
        statusKamera.textContent = 'Posisikan wajah dan kartu di dalam bingkai.';
      } catch (error) {
        tombolNyalakan.disabled = false;
        statusKamera.textContent = 'Kamera tidak dapat dibuka. Izinkan akses kamera lalu coba lagi.';
      }
    }

    tombolNyalakan.addEventListener('click', nyalakanKamera);

    tombolAmbil.addEventListener('click', () => {
      if (!video.videoWidth || !video.videoHeight) {
        statusKamera.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
        return;
      }

      const rasio = 4 / 3;
      let lebar = video.videoWidth;
      let tinggi = video.videoHeight;
      if (lebar / tinggi > rasio) {
        lebar = tinggi * rasio;
      } else {
        tinggi = lebar / rasio;
      }
      const x = (video.videoWidth - lebar) / 2;
      const y = (video.videoHeight - tinggi) / 2;
      canvas.width = Math.round(lebar);
      canvas.height = Math.round(tinggi);
      const konteks = canvas.getContext('2d');
      konteks.translate(canvas.width, 0);
      konteks.scale(-1, 1);
      konteks.drawImage(video, x, y, lebar, tinggi, 0, 0, canvas.width, canvas.height);

      canvas.toBlob(blob => {
        if (!blob) {
          statusKamera.textContent = 'Foto tidak berhasil diambil. Silakan coba lagi.';
          return;
        }

        if (!['image/jpeg', 'image/png'].includes(blob.type)) {
          statusKamera.textContent = 'Format foto kamera tidak didukung. Silakan coba lagi.';
          return;
        }

        const tipeFoto = blob.type;
        const ekstensi = tipeFoto === 'image/png' ? 'png' : 'jpg';
        const file = new File([blob], `foto-verifikasi.${ekstensi}`, { type: tipeFoto });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        inputFoto.files = transfer.files;
        video.classList.add('hidden');
        canvas.classList.remove('hidden');
        panduanWajah.classList.add('hidden');
        panduanKartu.classList.add('hidden');
        tombolAmbil.classList.add('hidden');
        tombolUlangi.classList.remove('hidden');
        tombolKirim.classList.remove('hidden');
        statusKamera.textContent = 'Periksa hasil foto. Kamu bisa mengulanginya sebelum mengirim.';
        hentikanKamera();
      }, 'image/jpeg', 0.9);
    });

    tombolUlangi.addEventListener('click', () => {
      inputFoto.value = '';
      tombolKirim.classList.add('hidden');
      tombolNyalakan.classList.remove('hidden');
      tombolUlangi.classList.add('hidden');
      nyalakanKamera();
    });

    window.addEventListener('beforeunload', hentikanKamera);
  </script>
@endsection
