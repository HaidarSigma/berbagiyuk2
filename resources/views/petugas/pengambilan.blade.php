@extends('petugas.layout')
@section('judul', 'Pengambilan')
@section('isi')
  @php
    $wa   = fn ($no) => 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $no));
    $peta = fn ($lat, $lng) => $lat ? 'https://www.google.com/maps?q='.$lat.','.$lng : null;
  @endphp

  <h2 class="font-extrabold mb-2">Menunggu diambil <span class="text-sm font-normal text-gray-500">(tugasku)</span></h2>

  @if ($kelompok->isNotEmpty())
    <section class="mb-4 rounded-2xl border border-blue-100 bg-blue-50 p-4" aria-labelledby="judul-rute-penjemputan">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h3 id="judul-rute-penjemputan" class="font-bold text-blue-950">Susun rute penjemputan</h3>
          <p class="mt-1 text-xs text-blue-900">Pilih maksimal 4 alamat yang sudah menjadi tugasmu. Google Maps akan mengikuti urutan tugas di halaman.</p>
          <p id="pesan-rute-penjemputan" class="mt-1 text-xs text-blue-800" aria-live="polite">Belum ada lokasi dipilih.</p>
        </div>
        <a id="buka-rute-penjemputan" href="#" target="_blank" rel="noopener" tabindex="-1" aria-disabled="true" class="pointer-events-none inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white opacity-50">
          <x-ikon nama="peta" class="h-4 w-4" /> Buka rute di Google Maps
        </a>
      </div>
    </section>
  @endif

  @forelse ($kelompok as $grup)
    @php $b0 = $grup->first()->barang; $d = $b0->user; @endphp
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-4 space-y-3">
      <div class="text-sm space-y-1">
        @if ($b0->latitude && $b0->longitude)
          <label class="mb-2 inline-flex cursor-pointer items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-900">
            <input type="checkbox" class="pilih-alamat-rute mt-0.5" data-lat="{{ $b0->latitude }}" data-lng="{{ $b0->longitude }}">
            <span>Pilih alamat ini untuk rute</span>
          </label>
        @else
          <p class="mb-2 text-xs text-amber-800">Lokasi peta donatur belum tersedia, jadi alamat ini tidak bisa dimasukkan ke rute.</p>
        @endif
        <div class="text-xs font-semibold text-gray-500">AMBIL DARI DONATUR · {{ $grup->count() }} BARANG</div>
        @if ($b0->donasi?->kebutuhanMendesak)
          <div class="rounded-lg bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-900">Kampanye khusus: {{ $b0->donasi->kebutuhanMendesak->judul }} — {{ $b0->donasi->kebutuhanMendesak->lokasi }}</div>
        @endif
        <div class="font-semibold">{{ $d->name }}</div>
        <div class="text-gray-600">{{ $d->alamat }}</div>
        <div class="text-xs text-gray-500">Area: {{ $b0->lokasi }}</div>
        <div class="flex flex-wrap gap-3 pt-1 font-semibold text-blue-700">
          @if ($peta($b0->latitude, $b0->longitude))<a target="_blank" href="{{ $peta($b0->latitude, $b0->longitude) }}" class="inline-flex items-center gap-1"><x-ikon nama="peta" class="w-4 h-4" /> Peta</a>@endif
          <a href="tel:{{ $d->no_hp }}" class="inline-flex items-center gap-1"><x-ikon nama="telepon" class="w-4 h-4" /> Telepon</a>
          <a target="_blank" href="{{ $wa($d->no_hp) }}" class="inline-flex items-center gap-1"><x-ikon nama="pesan" class="w-4 h-4" /> WhatsApp</a>
        </div>
      </div>

      <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-900">
        <span class="font-semibold">Langkahmu:</span> cocokkan label QR setiap barang, ambil barang yang dipilih, lalu unggah satu foto bukti untuk masing-masing barang.
      </div>
      @php $jadwalRencana = $grup->first()->rencana_ambil_at; @endphp
      <section class="rounded-xl border border-violet-200 bg-violet-50 p-3 dark:border-violet-900 dark:bg-violet-950/20">
        <div class="flex items-start gap-2">
          <x-ikon nama="kalender" class="mt-0.5 h-4 w-4 shrink-0 text-violet-700" />
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-bold text-violet-950 dark:text-violet-100">Rencana waktu penjemputan</h3>
            <p class="mt-0.5 text-xs text-violet-900 dark:text-violet-200">Admin dapat melihat jadwal ini. Perbarui jika rencanamu berubah.</p>
            @if ($jadwalRencana)
              <p class="mt-1 text-xs font-semibold text-violet-950 dark:text-violet-100">Jadwal saat ini: {{ $jadwalRencana->locale('id')->translatedFormat('l, d F Y · H:i') }}</p>
            @endif
            <form method="POST" action="/petugas/pengambilan/jadwalkan" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-end" data-memuat="Menyimpan rencana...">
              @csrf
              @foreach ($grup as $p)<input type="hidden" name="id[]" value="{{ $p->id }}">@endforeach
              <label class="min-w-0 flex-1 text-xs font-semibold text-violet-950 dark:text-violet-100">{{ $jadwalRencana ? 'Ubah rencana waktu' : 'Pilih waktu penjemputan' }}
                <input type="datetime-local" name="rencana_ambil_at" value="{{ $jadwalRencana?->format('Y-m-d\\TH:i') }}" min="{{ now()->format('Y-m-d\\TH:i') }}" required class="mt-1 w-full rounded-lg border border-violet-200 bg-white px-3 py-2 text-sm text-gray-900 dark:bg-gray-900 dark:text-white">
              </label>
              <button class="shrink-0 rounded-lg bg-violet-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-violet-800">Simpan rencana</button>
            </form>
          </div>
        </div>
      </section>
      <form method="POST" action="/petugas/pengambilan/selesai" enctype="multipart/form-data" data-memuat="Menyimpan..." class="form-ambil space-y-3">
        @csrf
        <div class="text-sm font-semibold">Barang yang diambil (hilangkan centang kalau tidak jadi)</div>
        @foreach ($grup as $p)
          @php $b = $p->barang; @endphp
          <label class="flex items-start gap-2 border rounded-lg p-2 text-sm">
            <input type="checkbox" name="pengambilan_id[]" value="{{ $p->id }}" data-token-hash="{{ hash('sha256', $b->token) }}" checked class="mt-1">
            <span>
              <b>{{ $b->judul }}</b> <span class="text-xs text-gray-500">· {{ $b->kategori->nama }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif</span>
              @if ($b->isMakanan())
                <span class="block text-[11px] text-amber-800">Batas konsumsi: {{ $b->tanggal_kedaluwarsa ? $b->tanggal_kedaluwarsa->format('d/m/Y') : 'Belum diisi' }} · Penyimpanan: {{ $b->cara_penyimpanan ?: 'Belum diisi' }}</span>
              @endif
              <span class="block text-[11px] text-gray-500">Label berakhiran <b class="font-mono">{{ substr($b->token, -4) }}</b></span>
            </span>
          </label>
          <div class="ml-6 mb-3 grid gap-2 rounded-lg border border-violet-100 bg-violet-50 p-3 sm:grid-cols-[minmax(140px,0.7fr)_minmax(0,1.3fr)]">
            <label for="jumlah-ditemukan-{{ $p->id }}" class="min-w-0 text-xs font-semibold text-violet-950">Jumlah yang diterima ({{ $b->satuan }})
              <input id="jumlah-ditemukan-{{ $p->id }}" type="number" name="jumlah_ditemukan[{{ $p->id }}]" min="0" max="99999999.99" step="0.01" value="{{ old('jumlah_ditemukan.'.$p->id, $b->jumlah) }}" required class="mt-1 w-full rounded-lg border border-violet-200 bg-white px-3 py-2 text-sm text-gray-900">
            </label>
            <label for="catatan-kondisi-{{ $p->id }}" class="min-w-0 text-xs font-semibold text-violet-950">Catatan kondisi (opsional)
              <input id="catatan-kondisi-{{ $p->id }}" type="text" name="catatan_kondisi[{{ $p->id }}]" value="{{ old('catatan_kondisi.'.$p->id) }}" maxlength="500" placeholder="Isi jika kondisi berbeda atau ada kerusakan" class="mt-1 w-full rounded-lg border border-violet-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400">
            </label>
            <p class="text-[11px] leading-relaxed text-violet-900 sm:col-span-2">Perbedaan jumlah atau catatan kondisi akan menahan barang untuk ditinjau admin. Unggah foto bukti di bawah.</p>
          </div>
          <div class="ml-6 mb-3 rounded-lg border border-blue-100 bg-blue-50 p-3">
            <label for="foto-pengambilan-{{ $p->id }}" class="mb-1 block text-xs font-semibold text-blue-900">Foto bukti pengambilan: {{ $b->judul }}</label>
            <input id="foto-pengambilan-{{ $p->id }}" type="file" name="foto_pengambilan[{{ $p->id }}]" accept="image/*" capture="environment" data-foto-pengambilan="{{ $p->id }}" required class="w-full text-xs">
            <p class="mt-1 text-[11px] text-blue-800">Ambil satu foto yang memperlihatkan barang dan labelnya.</p>
          </div>
          <div class="ml-6 mb-2">@include('partials.media-barang', ['barang' => $b])</div>
        @endforeach

        <div class="rounded-xl bg-slate-50 border p-3 space-y-2">
          <div class="text-sm font-semibold">Pindai label QR pada barang <span class="text-xs font-normal text-gray-500">(<span class="hitung">0</span> label dipindai)</span></div>
          <p class="text-xs text-gray-500">Arahkan QR ke tengah kotak kamera. Pastikan cukup terang dan QR terlihat jelas.</p>

          <div class="flex flex-wrap gap-2">
            <button type="button" class="btn-kamera inline-flex items-center gap-1.5 bg-gray-800 text-white rounded-lg px-3 py-2 text-sm"><x-ikon nama="kamera" class="w-4 h-4" /> Kamera</button>
            <label class="inline-flex items-center gap-1.5 bg-gray-800 text-white rounded-lg px-3 py-2 text-sm cursor-pointer">
              <x-ikon nama="gambar" class="w-4 h-4" /> Foto label
              <input type="file" accept="image/*" capture="environment" class="input-foto-label hidden">
            </label>
          </div>

          <div class="area-kamera hidden space-y-2">
            <div id="reader-{{ $loop->index }}" class="rounded-lg overflow-hidden"></div>
            <button type="button" class="btn-stop text-xs text-red-600">Tutup kamera</button>
          </div>

          <div class="flex gap-2">
            <input name="token_manual" class="input-manual flex-1 border rounded-lg px-3 py-2 text-xs font-mono uppercase" placeholder="Atau ketik ID: BY-...">
            <button type="button" class="btn-manual bg-gray-200 rounded-lg px-3 text-sm">Tambah</button>
          </div>

          <p class="pesan-scan text-xs text-red-600"></p>
          <div class="daftar-token flex flex-wrap gap-2"></div>
        </div>

        <p class="text-xs text-gray-600">Setiap barang yang dicentang wajib memiliki foto bukti pengambilan masing-masing.</p>
        <button class="w-full bg-blue-700 text-white rounded-xl py-2.5 font-semibold hover:bg-blue-800">Tandai Sudah Diambil</button>
      </form>

      <div class="flex flex-wrap gap-3 text-xs">
        @foreach ($grup as $p)
          @if ($p->status_pengalihan === 'menunggu')
            <div class="w-full rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
              <p class="font-semibold">Admin meminta konfirmasi pengalihan tugas: {{ $p->barang->judul }}</p>
              <p class="mt-1 text-xs">Setuju akan mengembalikan tugas ke antrean agar petugas lain bisa mengambilnya. Tolak jika kamu tetap akan menjemput barang.</p>
              <div class="mt-2 flex flex-wrap gap-2">
                <form method="POST" action="/petugas/pengambilan/{{ $p->id }}/tanggapi-pengalihan">@csrf<input type="hidden" name="keputusan" value="setuju"><button class="rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white">Setuju dialihkan</button></form>
                <form method="POST" action="/petugas/pengambilan/{{ $p->id }}/tanggapi-pengalihan">@csrf<input type="hidden" name="keputusan" value="tolak"><button class="rounded-lg border border-amber-400 px-3 py-2 text-xs font-semibold text-amber-900">Tolak, tetap menjemput</button></form>
              </div>
            </div>
          @elseif ($p->status_pengalihan === 'ditolak')
            <p class="w-full text-xs text-gray-500">Kamu menolak pengalihan dan tetap bertanggung jawab menjemput barang ini.</p>
          @else
            <form method="POST" action="/petugas/pengambilan/{{ $p->id }}/lepas" data-konfirmasi="Lepas tugas ini?">@csrf
              <button class="text-red-600">Lepas: {{ \Illuminate\Support\Str::limit($p->barang->judul, 22) }}</button>
            </form>
          @endif
          <details class="w-full rounded-lg border border-red-200 bg-red-50 p-3">
            <summary class="cursor-pointer font-semibold text-red-700">Curiga ada masalah dengan barang {{ \Illuminate\Support\Str::limit($p->barang->judul, 35) }}?</summary>
            <form method="POST" action="/petugas/pengambilan/{{ $p->id }}/laporkan" class="mt-2 flex flex-col gap-2 sm:flex-row" data-konfirmasi="Hentikan pengambilan barang ini dan kirim laporan ke admin? Barang akan ditahan sampai ditinjau.">
              @csrf
              <textarea name="alasan_pemeriksaan" rows="2" maxlength="500" required placeholder="Jelaskan alasan kecurigaan secara singkat" class="min-w-0 flex-1 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs"></textarea>
              <button class="shrink-0 rounded-lg bg-red-700 px-3 py-2 text-xs font-semibold text-white hover:bg-red-800">Hentikan &amp; laporkan</button>
            </form>
            <p class="mt-1 text-[11px] text-red-700">Petugas tidak perlu menyelidiki. Admin akan meninjau laporan sebelum barang masuk kembali ke antrean.</p>
          </details>
        @endforeach
      </div>
    </div>
  @empty
    <p class="text-sm text-gray-500 mb-4">Belum ada tugas yang menunggu diambil. Ambil dari daftar di bawah.</p>
  @endforelse

  <h2 class="font-extrabold mb-2 mt-6">Tersedia untuk diambil</h2>
  <div class="space-y-3">
    @forelse ($tersedia as $grup)
      @php $b0 = $grup->first()->barang; @endphp
      <div class="bg-white rounded-2xl shadow-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
          <div class="font-bold">
            {{ \Illuminate\Support\Str::before($b0->user->name, ' ') }}
            <span class="text-xs font-normal text-gray-500">· {{ $b0->lokasi }}</span>
            <span class="text-[11px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $grup->count() }} barang dalam pengambilan</span>
          </div>
          <ul class="text-sm text-gray-700 list-disc ml-5">
            @foreach ($grup as $p)
              <li>{{ $p->barang->judul }} <span class="text-xs text-gray-500">· {{ $p->barang->kategori->nama }} · {{ $p->barang->labelKondisi() }}@if ($p->barang->jumlahLabel()) · {{ $p->barang->jumlahLabel() }}@endif</span>
                @if ($p->barang->isMakanan())
                  <span class="block text-[11px] text-amber-800">Batas konsumsi: {{ $p->barang->tanggal_kedaluwarsa ? $p->barang->tanggal_kedaluwarsa->format('d/m/Y') : 'Belum diisi' }} · Penyimpanan: {{ $p->barang->cara_penyimpanan ?: 'Belum diisi' }}</span>
                @endif
              </li>
            @endforeach
          </ul>
          @foreach ($grup as $p)
            <div class="mt-2">@include('partials.media-barang', ['barang' => $p->barang])</div>
          @endforeach
        </div>
        <div class="text-xs text-gray-500">Tugas ini belum diambil. Pilih tombol berikut jika kamu siap menjemput barang.</div>
        <form method="POST" action="/petugas/pengambilan/ambil">@csrf
          @foreach ($grup as $p)<input type="hidden" name="id[]" value="{{ $p->id }}">@endforeach
          <button class="w-full sm:w-auto bg-blue-700 text-white rounded-xl px-5 py-2.5 text-sm font-semibold hover:bg-blue-800">Ambil {{ $grup->count() }} barang</button>
        </form>
      </div>
    @empty
      <p class="text-sm text-gray-500">Belum ada barang yang perlu diambil. Tugas muncul setelah tim verifikasi menyetujui barang donatur.</p>
    @endforelse
  </div>

  <div id="reader-berkas" class="hidden"></div>

  <script src="{{ asset("vendor/html5-qrcode/html5-qrcode.min.js") }}"></script>
  <script nonce="{{ $cspNonce ?? '' }}">
    const POLA = /^BY-[A-Z0-9]{24}$/;
    let aktif = null;

    const pesan  = (form, teks) => form.querySelector('.pesan-scan').textContent = teks || '';
    const hitung = form => form.querySelector('.hitung').textContent = form.querySelectorAll('input[name="token_barang[]"]').length;

    function tokenGagal(form, token, teks) {
      const daftar = form.querySelector('.daftar-token');
      daftar.querySelectorAll('.token-gagal').forEach(chip => chip.remove());
      const chip = document.createElement('span');
      chip.className = 'token-gagal inline-flex items-center gap-1 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800';
      chip.textContent = '✕ ID …' + (token ? token.slice(-4) : '????');
      daftar.appendChild(chip);
      pesan(form, teks);
    }

    async function hashToken(token) {
      const data = new TextEncoder().encode(token);
      const hasil = await crypto.subtle.digest('SHA-256', data);
      return Array.from(new Uint8Array(hasil), byte => byte.toString(16).padStart(2, '0')).join('');
    }

    async function tambahToken(form, teks) {
      const t = (teks || '').trim().toUpperCase();
      if (!POLA.test(t)) { tokenGagal(form, t, 'Format label tidak dikenali. Periksa kembali ID pada label barang.'); return false; }
      if (form.querySelector('input[name="token_barang[]"][value="' + t + '"]')) { pesan(form, 'Label ini sudah dipindai.'); return false; }

      // crypto.subtle hanya tersedia di secure context. Jika tidak ada, teruskan
      // ID ke server untuk dicocokkan dengan tugas petugas yang dipilih.
      if (window.crypto?.subtle) {
        try {
          const sidik = await hashToken(t);
          const tokenTerpilih = Array.from(form.querySelectorAll('input[name="pengambilan_id[]"]:checked'), input => input.dataset.tokenHash || '');
          if (!tokenTerpilih.includes(sidik)) { tokenGagal(form, t, 'ID ini tidak cocok dengan barang yang dipilih. Pindai label barang yang benar.'); return false; }
        } catch (e) {
          // Pemeriksaan akhir tetap dilakukan server saat formulir dikirim.
        }
      }

      const h = document.createElement('input');
      h.type = 'hidden'; h.name = 'token_barang[]'; h.value = t;
      form.appendChild(h);

      const chip = document.createElement('span');
      chip.className = 'inline-flex items-center gap-1 bg-green-100 text-green-800 rounded-full px-2 py-0.5 text-xs font-mono';
      chip.innerHTML = 'OK …' + t.slice(-4) + ' <button type="button" class="text-green-900 font-sans font-bold">×</button>';
      chip.querySelector('button').onclick = () => { h.remove(); chip.remove(); hitung(form); };
      form.querySelectorAll('.token-gagal').forEach(chip => chip.remove());
      form.querySelector('.daftar-token').appendChild(chip);

      pesan(form, '');
      hitung(form);
      if (navigator.vibrate) navigator.vibrate(80);
      return true;
    }

    async function hentikan() {
      if (!aktif) return;
      try { await aktif.inst.stop(); aktif.inst.clear(); } catch (e) {}
      aktif.area.classList.add('hidden');
      aktif = null;
    }

    async function mulaiKamera(form, idx) {
      if (!window.isSecureContext) {
        pesan(form, 'Kamera langsung butuh HTTPS. Pakai tombol "Foto label" atau ketik ID.');
        return;
      }
      await hentikan();

      const area = form.querySelector('.area-kamera');
      area.classList.remove('hidden');
      const inst = new Html5Qrcode('reader-' + idx);
      aktif = { inst, area };

      try {
        const kameraList = await Html5Qrcode.getCameras();
        if (!kameraList.length) throw new Error('Kamera tidak ditemukan.');
        const kamera = kameraList.find(k => /back|rear|environment|belakang/i.test(k.label)) || kameraList[0];
        await inst.start(kamera.id, {
          fps: 10,
          qrbox: (lebar, tinggi) => {
            const ukuran = Math.min(320, Math.floor(Math.min(lebar, tinggi) * 0.85));
            return { width: ukuran, height: ukuran };
          },
        }, teks => tambahToken(form, teks));
      } catch (e) {
        area.classList.add('hidden');
        aktif = null;
        const alasan = {
          NotAllowedError: 'Izin kamera ditolak. Izinkan akses kamera untuk situs ini di browser.',
          NotFoundError: 'Kamera tidak ditemukan.',
          NotReadableError: 'Kamera sedang dipakai aplikasi lain.',
          OverconstrainedError: 'Kamera tidak mendukung mode yang diminta.',
        }[e?.name] || e?.message || 'Periksa izin akses dan koneksi kamera.';
        pesan(form, `${alasan} Pakai "Foto label" atau ketik ID.`);
      }
    }

    async function dariFoto(form, berkas) {
      if (!berkas) return;
      const inst = new Html5Qrcode('reader-berkas');
      try {
        tambahToken(form, await inst.scanFile(berkas, false));
      } catch (e) {
        pesan(form, 'QR tidak terbaca. Pastikan foto jelas dan seluruh QR terlihat.');
      } finally {
        try { inst.clear(); } catch (e) {}
      }
    }

    document.querySelectorAll('.form-ambil').forEach((form, idx) => {
      const manual = form.querySelector('.input-manual');

      form.querySelector('.btn-kamera').onclick = () => mulaiKamera(form, idx);
      form.querySelector('.btn-stop').onclick = hentikan;
      form.querySelector('.input-foto-label').onchange = e => { dariFoto(form, e.target.files[0]); e.target.value = ''; };
      form.querySelector('.btn-manual').onclick = async () => { if (await tambahToken(form, manual.value)) manual.value = ''; };
      manual.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); form.querySelector('.btn-manual').click(); } };
      form.querySelectorAll('input[name="pengambilan_id[]"]').forEach(checkbox => {
        const foto = form.querySelector('[data-foto-pengambilan="' + checkbox.value + '"]');
        const aturFoto = () => {
          foto.disabled = !checkbox.checked;
          foto.required = checkbox.checked;
        };
        checkbox.addEventListener('change', aturFoto);
        aturFoto();
      });
      form.addEventListener('submit', hentikan);
    });

    const pilihanAlamatRute = Array.from(document.querySelectorAll('.pilih-alamat-rute'));
    const tombolRute = document.getElementById('buka-rute-penjemputan');
    const pesanRute = document.getElementById('pesan-rute-penjemputan');

    function perbaruiRutePenjemputan() {
      if (!tombolRute || !pesanRute) return;

      const dipilih = pilihanAlamatRute.filter(input => input.checked);
      const terlaluBanyak = dipilih.length > 4;
      pesanRute.textContent = terlaluBanyak
        ? 'Maksimal 4 lokasi untuk satu rute. Kurangi pilihanmu.'
        : dipilih.length === 0
          ? 'Belum ada lokasi dipilih.'
          : `${dipilih.length} lokasi dipilih. Urutannya mengikuti daftar tugas di halaman.`;

      const bisaBuka = dipilih.length > 0 && !terlaluBanyak;
      tombolRute.setAttribute('aria-disabled', String(!bisaBuka));
      tombolRute.tabIndex = bisaBuka ? 0 : -1;
      tombolRute.classList.toggle('pointer-events-none', !bisaBuka);
      tombolRute.classList.toggle('opacity-50', !bisaBuka);
      if (!bisaBuka) {
        tombolRute.href = '#';
        return;
      }

      const titik = dipilih.map(input => `${input.dataset.lat},${input.dataset.lng}`);
      const tujuan = titik.pop();
      const parameter = new URLSearchParams({ api: '1', destination: tujuan, travelmode: 'driving' });
      if (titik.length) parameter.set('waypoints', titik.join('|'));
      tombolRute.href = `https://www.google.com/maps/dir/?${parameter.toString()}`;
    }

    pilihanAlamatRute.forEach(input => input.addEventListener('change', perbaruiRutePenjemputan));
    perbaruiRutePenjemputan();
  </script>
@endsection
