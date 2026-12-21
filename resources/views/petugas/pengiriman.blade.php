@extends('petugas.layout')
@section('judul', 'Pengiriman')
@section('isi')
  <style>
    .tanpa-penanda-ringkasan { list-style: none; }
    .tanpa-penanda-ringkasan::-webkit-details-marker { display: none; }
  </style>
  @php
    $wa    = fn ($no) => 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $no));
    $peta  = fn ($lat, $lng) => $lat ? 'https://www.google.com/maps?q='.$lat.','.$lng : null;
    $jenis = \App\Models\Barang::JENIS;
    $posko = config('posko');
  @endphp

  <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-sm mb-5 space-y-1">
    <div class="font-semibold text-blue-900 flex items-center gap-1.5"><x-ikon nama="paket" class="w-4 h-4" /> Barang diambil dari {{ $posko['nama'] }}</div>
    <div class="text-blue-800">{{ $posko['alamat'] }}</div>
    @if ($peta($posko['latitude'], $posko['longitude']))
      <a target="_blank" href="{{ $peta($posko['latitude'], $posko['longitude']) }}" class="inline-flex items-center gap-1 font-semibold text-blue-700"><x-ikon nama="peta" class="w-4 h-4" /> Peta posko</a>
    @endif
  </div>

  <h2 class="font-extrabold mb-2">Pengirimanku</h2>
  @forelse ($saya as $t)
    @php $b = $t->permintaan->barang; $n = $t->permintaan->penerima; @endphp
    @php $jadwalMendatang = $t->jadwal_ulang_at && $t->jadwal_ulang_at->isFuture(); @endphp
    <article class="mb-4 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5">
      <div class="space-y-4">
      <div class="flex justify-between items-start gap-3">
        <div>
          <div class="font-extrabold">{{ $b->judul }}</div>
          <div class="text-xs text-gray-500">{{ $b->kategori->nama }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif · Tugas #{{ $t->id }}</div>
          @if ($b->donasi?->kebutuhanMendesak)
            <div class="text-xs font-semibold text-orange-800">Kampanye khusus: {{ $b->donasi->kebutuhanMendesak->judul }}</div>
          @endif
          @if ($b->isMakanan())
            <div class="text-xs text-amber-800">Batas konsumsi: {{ $b->tanggal_kedaluwarsa ? $b->tanggal_kedaluwarsa->format('d/m/Y') : 'Belum diisi' }} · Penyimpanan: {{ $b->cara_penyimpanan ?: 'Belum diisi' }}</div>
          @endif
        </div>
        @if ($jadwalMendatang)
          <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Dijadwalkan ulang</span>
        @else
          <span class="shrink-0 rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">Menuju penerima</span>
        @endif
      </div>
      @include('partials.media-barang', ['barang' => $b])

      @if ($jadwalMendatang)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-relaxed text-amber-900">
          <div class="font-semibold">Jadwal pengantaran baru</div>
          <div>{{ $t->jadwal_ulang_at->locale('id')->translatedFormat('l, d F Y · H:i') }}</div>
          <p class="mt-1 text-xs text-amber-800">Antarkan pada waktu tersebut. Barang tetap dialokasikan untuk penerima ini.</p>
        </div>
      @endif

      <div class="rounded-xl border p-3 text-sm space-y-1">
        <div class="text-xs font-semibold text-gray-500">ANTAR KE PENERIMA</div>
        <div class="font-semibold">{{ $n->name }} <span class="text-xs font-normal text-gray-500">({{ $jenis[$n->jenis_penerima] ?? '-' }})</span></div>
        <div class="text-gray-600">{{ $n->alamat }}</div>
        @if (filled($t->permintaan->catatan_pengantaran))
          <div class="mt-2 rounded-lg border border-blue-100 bg-blue-50 p-3">
            <div class="text-xs font-semibold text-blue-900">Catatan pengantaran dari penerima</div>
            <p class="mt-1 whitespace-pre-line text-sm text-blue-900">{{ $t->permintaan->catatan_pengantaran }}</p>
          </div>
        @endif
        <div class="flex flex-wrap gap-3 pt-1 font-semibold text-blue-700">
          @if ($peta($n->latitude, $n->longitude))<a target="_blank" href="{{ $peta($n->latitude, $n->longitude) }}" class="inline-flex items-center gap-1"><x-ikon nama="peta" class="w-4 h-4" /> Peta</a>@endif
          <a href="tel:{{ $n->no_hp }}" class="inline-flex items-center gap-1"><x-ikon nama="telepon" class="w-4 h-4" /> Telepon</a>
          <a target="_blank" href="{{ $wa($n->no_hp) }}" class="inline-flex items-center gap-1"><x-ikon nama="pesan" class="w-4 h-4" /> WhatsApp</a>
        </div>
      </div>

      <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/perkiraan-tiba" class="rounded-xl border border-green-100 bg-green-50/60 p-3 sm:p-4" data-memuat="Menyimpan perkiraan...">
          @csrf
          <div class="mb-3">
            <div class="text-sm font-semibold text-gray-900">Perkiraan waktu tiba</div>
            @if ($t->perkiraan_tiba_mulai_at && $t->perkiraan_tiba_sampai_at)
              <p class="mt-1 text-sm text-green-800">Saat ini: {{ $t->perkiraan_tiba_mulai_at->locale('id')->translatedFormat('d M Y, H:i') }}–{{ $t->perkiraan_tiba_sampai_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
            @else
              <p class="mt-1 text-xs text-gray-600">Isi setelah kamu menghubungi penerima. Penerima akan diberi tahu saat perkiraan disimpan.</p>
            @endif
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-xs font-semibold text-gray-700">Mulai
              <input type="datetime-local" name="perkiraan_tiba_mulai_at" value="{{ $t->perkiraan_tiba_mulai_at?->format('Y-m-d\\TH:i') }}" required class="mt-1 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm font-normal focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100">
            </label>
            <label class="block text-xs font-semibold text-gray-700">Sampai
              <input type="datetime-local" name="perkiraan_tiba_sampai_at" value="{{ $t->perkiraan_tiba_sampai_at?->format('Y-m-d\\TH:i') }}" required class="mt-1 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm font-normal focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100">
            </label>
          </div>
          <button class="mt-3 w-full rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 sm:w-auto">{{ $t->perkiraan_tiba_mulai_at ? 'Perbarui perkiraan & beri tahu penerima' : 'Simpan perkiraan & beri tahu penerima' }}</button>
      </form>

      <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-900">
        <span class="font-semibold">Langkahmu:</span> antar barang, minta kode 6 angka dari penerima, lalu unggah foto bukti serah terima.
      </div>
      @unless ($jadwalMendatang)
      <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/selesai" enctype="multipart/form-data" data-memuat="Menyimpan..." class="space-y-2 rounded-xl border border-gray-100 bg-gray-50 p-3 sm:p-4">
        @csrf
        <label class="text-sm font-semibold">Kode serah terima (minta dari penerima)</label>
        <input name="kode" inputmode="numeric" maxlength="6" placeholder="6 angka" class="w-full border rounded-lg px-3 py-2 tracking-widest text-center text-lg" required>
        <label class="text-sm font-semibold">Foto bukti serah terima <span class="font-normal text-gray-500">(1–3 foto)</span></label>
        <input type="file" name="foto[]" accept="image/*" multiple data-maks-foto="3" class="w-full rounded-lg border border-gray-300 bg-white p-2 text-sm" required>
        <p class="text-xs text-gray-500">Unggah maksimal 3 foto (maks. 2 MB per foto) yang menunjukkan barang dan penerima dengan jelas. Bukti akan ditinjau admin.</p>
        <input name="catatan" maxlength="300" placeholder="Catatan (opsional)" class="w-full border rounded-lg px-3 py-2 text-sm">
        <button class="w-full bg-green-700 text-white rounded-xl py-2.5 font-semibold hover:bg-green-800">Selesaikan Pengantaran</button>
      </form>
      @endunless

      @unless ($jadwalMendatang)
      <details class="rounded-xl border border-amber-200 bg-amber-50/60 p-3 sm:p-4">
        <summary class="tanpa-penanda-ringkasan cursor-pointer select-none text-sm font-semibold text-amber-900">Pengantaran belum berhasil?</summary>
        <p class="mt-2 text-xs leading-relaxed text-gray-600">Laporkan kendalanya agar admin bisa meninjau jadwal berikutnya. Barang tetap dialokasikan untuk penerima yang sama.</p>
        <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/laporkan-gagal" class="mt-3 grid gap-3 sm:grid-cols-2" data-konfirmasi="Kirim laporan ini ke admin? Tugas akan ditahan sampai jadwal baru dikonfirmasi.">
          @csrf
          <div class="sm:col-span-2">
            <label for="kendala-{{ $t->id }}" class="mb-1 block text-xs font-semibold text-gray-700">Alasan</label>
            <select id="kendala-{{ $t->id }}" name="jenis_kendala" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-100">
              <option value="">Pilih kendala</option>
              <option value="penerima_berhalangan">Penerima sedang berhalangan</option>
              <option value="sulit_dihubungi">Penerima belum bisa dihubungi</option>
              <option value="alamat_tidak_ditemukan">Alamat belum ditemukan</option>
              <option value="penerima_menolak">Penerima menolak barang</option>
              <option value="kendala_lain">Kendala lain</option>
            </select>
          </div>
          <div>
            <label for="usulan-jadwal-{{ $t->id }}" class="mb-1 block text-xs font-semibold text-gray-700">Usulan waktu baru <span class="font-normal text-gray-500">(opsional)</span></label>
            <input id="usulan-jadwal-{{ $t->id }}" type="datetime-local" name="usulan_jadwal_ulang_at" class="w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-100">
          </div>
          <div>
            <label for="catatan-kendala-{{ $t->id }}" class="mb-1 block text-xs font-semibold text-gray-700">Catatan <span class="font-normal text-gray-500">(opsional)</span></label>
            <input id="catatan-kendala-{{ $t->id }}" name="catatan_kendala" maxlength="300" placeholder="Keterangan tambahan" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-100">
          </div>
          <button class="sm:col-span-2 w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">Kirim laporan ke admin</button>
        </form>
      </details>
      @endunless

      @include('partials.form-laporan-masalah', ['permintaan' => $t->permintaan])

      <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/lepas" data-konfirmasi="Lepas tugas ini?">@csrf
        <button class="text-xs text-red-600">Lepas tugas</button>
      </form>
      </div>
    </article>
  @empty
    <p class="text-sm text-gray-500 mb-4">Belum ada pengiriman yang kamu ambil.</p>
  @endforelse

  @if ($fotoUlang->isNotEmpty())
    <section class="mb-6 mt-6 space-y-3">
      <div>
        <h2 class="font-extrabold">Foto bukti perlu diperbaiki</h2>
        <p class="mt-1 text-sm text-gray-500">Pengantaran tetap tercatat selesai. Admin meminta foto yang lebih jelas; unggah 1–3 foto baru untuk mengganti bukti sebelumnya.</p>
      </div>
      @foreach ($fotoUlang as $t)
        @php $b = $t->permintaan->barang; @endphp
        <article class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm sm:p-5">
          <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)] lg:items-start">
            <div class="space-y-3">
              <div>
                <h3 class="font-bold text-gray-900">{{ $b->judul }}</h3>
                <p class="text-xs text-gray-500">Tugas #{{ $t->id }} · Pengantaran selesai {{ $t->selesai_at?->locale('id')->diffForHumans() }}</p>
              </div>
              <div class="rounded-xl border border-amber-100 bg-amber-50 p-3 text-sm">
                <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Alasan admin meminta foto ulang</div>
                <p class="mt-1 whitespace-pre-line text-gray-700">{{ $t->alasan_foto_serah_ulang }}</p>
              </div>
              <div class="flex flex-wrap gap-2">
                @foreach ($t->fotoSerahSemua() as $indeksFoto => $pathFoto)
                  <a href="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" target="_blank" rel="noopener" class="text-xs font-semibold text-blue-700">
                    <img src="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" alt="Foto bukti sebelumnya {{ $indeksFoto + 1 }}" loading="lazy" class="h-16 w-20 rounded-lg border border-gray-200 object-cover">
                    <span class="mt-1 block">Bukti lama {{ $indeksFoto + 1 }}</span>
                  </a>
                @endforeach
              </div>
            </div>
            <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/foto-serah-ulang" enctype="multipart/form-data" class="space-y-3 rounded-xl bg-gray-50 p-3 sm:p-4" data-memuat="Mengirim foto...">
              @csrf
              <label for="foto-ulang-{{ $t->id }}" class="block text-sm font-semibold text-gray-800">Unggah bukti baru <span class="font-normal text-gray-500">(maksimal 3 foto)</span></label>
              <input id="foto-ulang-{{ $t->id }}" type="file" name="foto[]" accept="image/*" multiple data-maks-foto="3" required class="w-full rounded-lg border border-gray-300 bg-white p-2 text-sm">
              <p class="text-xs text-gray-500">Maks. 2 MB per foto. Foto baru menggantikan bukti sebelumnya dan akan ditinjau admin kembali.</p>
              <button class="w-full rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">Kirim foto baru</button>
            </form>
          </div>
        </article>
      @endforeach
    </section>
  @endif

  <h2 class="font-extrabold mb-2 mt-6">Tersedia untuk diantar</h2>
  <div class="space-y-3">
    @forelse ($tersedia as $t)
      @php $b = $t->permintaan->barang; $n = $t->permintaan->penerima; $km = $t->jarakKm(); @endphp
      <div class="bg-white rounded-2xl shadow-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
          <div class="font-bold">{{ $b->judul }}</div>
          <div class="text-xs text-gray-500">{{ $b->kategori->nama }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif</div>
          @if ($b->donasi?->kebutuhanMendesak)
            <div class="text-xs font-semibold text-orange-800">Kampanye khusus: {{ $b->donasi->kebutuhanMendesak->judul }}</div>
          @endif
          <div class="flex items-center gap-1.5 text-sm text-gray-700"><x-ikon nama="rumah" class="w-4 h-4 text-gray-400" /> <span>Antar ke <b>{{ \Illuminate\Support\Str::before($n->name, ' ') }}</b> ({{ $jenis[$n->jenis_penerima] ?? '-' }})</span></div>
          @if ($km !== null)<div class="text-xs text-gray-500">Jarak dari posko sekitar {{ $km }} km</div>@endif
          @include('partials.media-barang', ['barang' => $b])
        </div>
        <div class="text-xs text-gray-500">Tugas ini belum diambil. Ambil tugas hanya jika kamu siap mengantar barang.</div>
        <form method="POST" action="/petugas/pengiriman/{{ $t->id }}/ambil">@csrf
          <button class="w-full sm:w-auto bg-blue-700 text-white rounded-xl px-5 py-2.5 text-sm font-semibold hover:bg-blue-800">Ambil Tugas</button>
        </form>
      </div>
    @empty
      <p class="text-sm text-gray-500">Belum ada pengiriman baru. Tugas muncul setelah tim verifikasi menyetujui permintaan penerima.</p>
    @endforelse
  </div>
  <script>
    document.addEventListener('change', function (event) {
      const input = event.target.closest('input[type="file"][data-maks-foto]');
      if (!input) return;
      const batas = Number(input.dataset.maksFoto || 3);
      if (input.files.length > batas) {
        alert(`Pilih maksimal ${batas} foto bukti.`);
        input.value = '';
      }
    });
  </script>
@endsection
