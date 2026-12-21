<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Barang Saya - BerbagiYuk</title>
  @include('partials.head-asset')
</head>
<body class="bg-gray-50 p-6">
  @if (session('bersihkan_draf_donasi'))
    <span hidden data-hapus-draf-form="donasi-{{ auth()->id() }}"></span>
  @endif
  @if (session('bersihkan_draf_ubah'))
    <span hidden data-hapus-draf-form="ubah-{{ auth()->id() }}-{{ session('bersihkan_draf_ubah') }}"></span>
  @endif
  <div class="max-w-3xl mx-auto space-y-4">
    <div class="flex justify-between items-center">
      <h1 class="text-2xl font-bold text-green-800">Barang Saya</h1>
      <div class="flex gap-3 text-sm items-center">
        @include('partials.notifikasi-link', ['kelas' => 'inline-flex items-center gap-2 text-green-800'])
        <a href="/berbagi" class="bg-green-800 text-white px-4 py-2 rounded-lg">+ Bagikan Barang</a>
        <a href="/" class="text-green-800">← Beranda</a>
      </div>
    </div>


    @if (session('status'))
      <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ session('status') }}</div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
      <form method="GET" action="/barang-saya" class="flex flex-wrap items-end gap-3">
        <label class="min-w-48 flex-1 text-sm font-semibold text-gray-700 dark:text-gray-200">
          Cari berdasarkan tanggal kirim
          <input type="date" name="tanggal" value="{{ $tanggalFilter }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal dark:bg-gray-900">
        </label>
        <button class="rounded-lg bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">Tampilkan</button>
        @if ($tanggalFilter)
          <a href="/barang-saya" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Hapus filter</a>
        @endif
      </form>
      <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
        {{ $barang->count() }} barang ditemukan{{ $tanggalFilter ? ' pada '.\Illuminate\Support\Carbon::parse($tanggalFilter)->locale('id')->translatedFormat('d F Y') : '' }}.
      </p>
    </div>

    @php
      $label = [
        'menunggu'  => ['Menunggu verifikasi', 'bg-yellow-100 text-yellow-800'],
        'disetujui' => ['Disetujui', 'bg-green-100 text-green-800'],
        'ditolak'   => ['Ditolak', 'bg-red-100 text-red-700'],
      ];
    @endphp

    @forelse ($barang as $b)
      <div id="barang-{{ $b->id }}" class="bg-white rounded-xl p-4 shadow-sm flex gap-4">
        <div class="w-24 h-24 shrink-0 rounded-lg bg-gray-200 overflow-hidden">
          @if ($b->foto)<img src="{{ \App\Support\Gambar::url($b->foto) }}" class="w-full h-full object-cover">@endif
        </div>
        <div class="flex-1">
          <div class="flex justify-between items-start gap-2">
            <div class="font-semibold">{{ $b->judul }}</div>
             @if ($b->donasi_id)<span class="text-[11px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $b->donasi?->barangs?->count() ?? 1 }} barang dalam donasi</span>@endif
            @if ($b->status === 'ditarik')
              <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Ditarik</span>
            @else
              <span class="text-xs px-2 py-0.5 rounded-full {{ $label[$b->verifikasi][1] }}">{{ $label[$b->verifikasi][0] }}</span>
            @endif
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-sm text-gray-500">
            <span>{{ $b->kategori->nama }} · {{ $b->labelKondisi() }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif ·</span>
            <span class="inline-flex cursor-default items-center gap-1"><x-ikon nama="lokasi" class="w-3.5 h-3.5 text-gray-400" /> {{ $b->lokasi }}</span>
          </div>
          @if ($b->donasi?->kebutuhanMendesak)
            <p class="text-xs font-semibold text-orange-800">Kampanye bantuan: {{ $b->donasi->kebutuhanMendesak->judul }} — {{ $b->donasi->kebutuhanMendesak->lokasi }}</p>
          @endif
          <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 mt-1">
        <span>Dikirim {{ $b->created_at->locale('id')->translatedFormat('d F Y') }}</span>
        <span aria-hidden="true">·</span>
        ID:
      <code class="bg-gray-100 rounded px-1.5 py-0.5 select-all break-all">{{ $b->token }}</code>
  <button type="button" data-salin="{{ $b->token }}" class="text-green-800 font-semibold">Salin</button>
</div>
<div class="mt-1">
  @include('partials.media-barang', ['barang' => $b])
</div>
          @php
            $tugasPengantaran = null;
            $petugasMengantar = false;
            if ($b->status === 'ditarik') {
              $statusTahapan = [
                ['judul' => 'Donasi dikirim', 'keterangan' => 'Barang berhasil diajukan.', 'status' => 'selesai'],
                ['judul' => 'Donasi ditarik', 'keterangan' => $b->alasan_ditarik ?: 'Barang ditarik dari proses donasi.', 'status' => 'dibatalkan', 'oleh' => 'Donatur atau admin', 'langkah' => 'Proses donasi untuk barang ini sudah berakhir.'],
              ];
            } elseif ($b->verifikasi === 'ditolak') {
              $statusTahapan = [
                ['judul' => 'Donasi dikirim', 'keterangan' => 'Barang berhasil diajukan.', 'status' => 'selesai'],
                ['judul' => 'Verifikasi barang', 'keterangan' => $b->alasan_tolak ?: 'Barang belum disetujui.', 'status' => 'ditolak', 'oleh' => 'Donatur', 'langkah' => 'Perbaiki data barang, lalu ajukan ulang jika ingin melanjutkan.'],
              ];
            } else {
              $disetujui = $b->verifikasi === 'disetujui';
              $sudahDiambil = in_array($b->status, ['tersedia', 'diproses', 'selesai'], true);
              $pengantaranSelesai = $b->status === 'selesai';
              $permintaanDisetujui = $b->permintaan->firstWhere('status', 'disetujui');
              $permintaanMenunggu = $b->permintaan->contains('status', 'menunggu');
              $tugasPengantaran = $permintaanDisetujui?->tugas;
              $petugasMengantar = $tugasPengantaran?->status === 'ditugaskan';
              $menungguPetugasPengantaran = $tugasPengantaran?->status === 'baru';
              $kampanyeMendesak = $b->donasi?->kebutuhanMendesak;

              $statusTahapan = [
                ['judul' => 'Donasi dikirim', 'keterangan' => 'Barang berhasil diajukan.', 'status' => 'selesai'],
                [
                  'judul' => 'Verifikasi barang',
                  'keterangan' => $disetujui ? 'Barang disetujui.' : 'Tim verifikasi sedang memeriksa barang.',
                  'status' => $disetujui ? 'selesai' : 'aktif',
                  'oleh' => $disetujui ? null : 'Tim verifikasi BerbagiYuk',
                  'langkah' => $disetujui ? null : 'Tunggu hasil pemeriksaan; kamu belum perlu melakukan apa pun.',
                ],
                [
                  'judul' => 'Pengambilan oleh petugas',
                  'keterangan' => ! $disetujui
                    ? 'Menunggu hasil verifikasi.'
                    : ($sudahDiambil
                      ? ($b->status === 'tersedia'
                        ? 'Barang sudah diambil petugas dan disimpan di posko.'
                        : 'Barang sudah diambil petugas dan diproses untuk penyaluran.')
                      : ($b->pengambilan && $b->pengambilan->status === 'ditugaskan'
                        ? 'Petugas sudah ditugaskan untuk menjemput barang.'
                        : 'Menunggu petugas menjemput barang.')),
                  'status' => ! $disetujui ? 'menunggu' : ($sudahDiambil ? 'selesai' : 'aktif'),
                  'oleh' => $disetujui && ! $sudahDiambil ? 'Petugas' : null,
                  'langkah' => $disetujui && ! $sudahDiambil ? 'Petugas akan menjemput barang. Pastikan barang siap; kamu belum perlu mengubah statusnya.' : null,
                ],
                [
                  'judul' => 'Penyaluran kepada penerima',
                  'keterangan' => $pengantaranSelesai
                    ? 'Barang sudah diterima oleh penerima.'
                    : ($petugasMengantar
                      ? 'Petugas sedang mengantar barang.'
                      : ($menungguPetugasPengantaran
                        ? 'Permintaan disetujui. Menunggu petugas menerima tugas pengantaran.'
                        : ($permintaanMenunggu
                          ? 'Ada permintaan penerima yang menunggu pemeriksaan.'
                          : ($b->status === 'diproses'
                            ? 'Permintaan disetujui. Tugas pengantaran sedang disiapkan.'
                            : 'Menunggu permintaan dari penerima.')))),
                  'status' => $pengantaranSelesai ? 'selesai' : (($b->status === 'diproses' || $permintaanMenunggu) ? 'aktif' : 'menunggu'),
                  'oleh' => $pengantaranSelesai || $petugasMengantar || $menungguPetugasPengantaran
                    ? 'Petugas'
                    : ($permintaanMenunggu
                      ? 'Tim verifikasi BerbagiYuk'
                      : ($b->status === 'tersedia' ? 'Penerima' : null)),
                  'langkah' => $pengantaranSelesai
                    ? 'Penyaluran selesai. Bukti serah terima tersedia di bawah.'
                    : ($petugasMengantar
                      ? 'Petugas sedang mengantar barang; kamu tidak perlu melakukan apa pun.'
                      : ($menungguPetugasPengantaran
                        ? 'Petugas perlu menerima tugas pengantaran. Kamu belum perlu melakukan apa pun.'
                        : ($permintaanMenunggu
                          ? 'Tim verifikasi akan memeriksa permintaan; kamu belum perlu melakukan apa pun.'
                          : ($b->status === 'diproses'
                            ? 'Tugas pengantaran sedang disiapkan.'
                            : ($b->status === 'tersedia' ? 'Menunggu penerima mengajukan permintaan barang.' : null))))),
                ],
              ];

              if ($kampanyeMendesak) {
                $statusTahapan[3] = [
                  'judul' => 'Dukungan kampanye mendesak',
                  'keterangan' => ! $disetujui
                    ? 'Barang akan dihitung sebagai dukungan setelah disetujui.'
                    : ($kampanyeMendesak->status === 'selesai'
                      ? 'Target kampanye sudah terpenuhi.'
                      : 'Barangmu sudah tercatat sebagai dukungan untuk kampanye '.$kampanyeMendesak->judul.'.'),
                  'status' => $disetujui ? 'selesai' : 'menunggu',
                  'oleh' => $disetujui ? null : 'Tim verifikasi BerbagiYuk',
                  'langkah' => $disetujui
                    ? 'Donasi ini menambah progres kampanye dan tidak menunggu permintaan penerima.'
                    : 'Tunggu hasil pemeriksaan agar dukunganmu dapat dihitung dalam progres kampanye.',
                ];
              }
            }
            $tahapRingkasan = collect($statusTahapan)->first(fn ($tahap) => $tahap['status'] !== 'selesai')
              ?? collect($statusTahapan)->last();
          @endphp
          @if ($b->verifikasi === 'ditolak' && $b->alasan_tolak)
            <p class="text-sm text-red-600 mt-1">Alasan: {{ $b->alasan_tolak }}</p>
          @endif
          <details class="laporan-accordion mt-3 min-w-0 rounded-xl bg-gray-50 p-3 dark:bg-gray-900">
            <summary class="laporan-accordion-summary flex cursor-pointer list-none items-center justify-between gap-3">
              <span class="min-w-0">
                <span class="block text-xs font-bold text-gray-700 dark:text-gray-200">Perkembangan status</span>
                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $tahapRingkasan['judul'] }}</span>
              </span>
              <x-ikon nama="panah-bawah" class="laporan-accordion-chevron h-4 w-4 shrink-0 text-gray-500 dark:text-gray-300" />
            </summary>
            <div class="laporan-accordion-content">
              @include('partials.timeline-status', ['statusTahapan' => $statusTahapan])
              @if ($petugasMengantar)
                @if ($tugasPengantaran?->perkiraan_tiba_mulai_at && $tugasPengantaran?->perkiraan_tiba_sampai_at)
                  <div class="mt-3 rounded-xl border border-blue-100 bg-blue-50 p-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-blue-800">Perkiraan waktu tiba di penerima</div>
                    <div class="mt-1 text-sm font-bold text-gray-900">{{ $tugasPengantaran->perkiraan_tiba_mulai_at->locale('id')->translatedFormat('d F Y, H:i') }}–{{ $tugasPengantaran->perkiraan_tiba_sampai_at->locale('id')->translatedFormat('d F Y, H:i') }}</div>
                    <p class="mt-1 text-xs text-gray-600">Perkiraan ini diisi petugas dan dapat berubah mengikuti kondisi perjalanan.</p>
                  </div>
                @else
                  <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600">Petugas belum mengisi perkiraan waktu tiba.</div>
                @endif
              @endif
              @if ($b->pengambilan && $b->pengambilan->foto_ambil)
                <div class="mt-3 rounded-xl bg-blue-50 p-3">
                  <p class="mb-2 text-xs font-semibold text-blue-900">Foto bukti penjemputan petugas</p>
                  <a href="/bukti-pengambilan/{{ $b->pengambilan->id }}" target="_blank" rel="noopener" class="inline-block">
                    <img src="/bukti-pengambilan/{{ $b->pengambilan->id }}" alt="Bukti penjemputan {{ $b->judul }}" class="max-h-48 max-w-full rounded-lg border border-blue-100 object-contain">
                  </a>
                </div>
              @endif
              @php
                $tugasSerahSelesai = $b->permintaan
                  ->first(fn ($permintaan) => $permintaan->status === 'disetujui' && $permintaan->tugas?->status === 'selesai')
                  ?->tugas;
              @endphp
              @if ($b->status === 'selesai' && $tugasSerahSelesai?->foto_serah)
                <div class="mt-3 rounded-xl bg-green-50 p-3">
                  <p class="mb-2 text-xs font-semibold text-green-900">Bukti serah terima kepada penerima</p>
                  <div class="flex flex-wrap gap-2">
                    @foreach ($tugasSerahSelesai->fotoSerahSemua() as $indeksFoto => $pathFoto)
                      <a href="/bukti/{{ $tugasSerahSelesai->id }}/serah?foto={{ $indeksFoto }}" target="_blank" rel="noopener" class="inline-block">
                        <img src="/bukti/{{ $tugasSerahSelesai->id }}/serah?foto={{ $indeksFoto }}" alt="Bukti barang {{ $b->judul }} nomor {{ $indeksFoto + 1 }}" loading="lazy" class="h-28 w-28 rounded-lg border border-green-200 object-cover">
                      </a>
                    @endforeach
                  </div>
                  @if ($tugasSerahSelesai->status_bukti_serah === 'menunggu_tinjauan')
                    <p class="mt-2 text-xs text-amber-800">Bukti foto sedang ditinjau admin.</p>
                  @elseif ($tugasSerahSelesai->status_bukti_serah === 'perlu_foto_ulang')
                    <p class="mt-2 text-xs text-amber-800">Admin sedang meminta petugas mengirim foto bukti yang lebih jelas.</p>
                  @endif
                  @if ($tugasSerahSelesai->selesai_at)
                    <p class="mt-2 text-xs text-green-800">Diterima {{ $tugasSerahSelesai->selesai_at->locale('id')->translatedFormat('d F Y, H:i') }}</p>
                  @endif
                </div>
              @endif
            </div>
          </details>
          @if ($b->pengambilan && $b->pengambilan->status === 'ditugaskan' && $b->pengambilan->petugas)
            <div class="mt-3">
              @include('partials.kartu-petugas', ['petugas' => $b->pengambilan->petugas, 'judul' => 'Petugas penjemput'])
            </div>
          @endif
          @foreach ($b->permintaan->where('status', 'disetujui') as $permintaanPetugas)
            @if ($permintaanPetugas->tugas?->petugas)
              <div class="mt-3">
                @include('partials.kartu-petugas', ['petugas' => $permintaanPetugas->tugas->petugas, 'judul' => 'Petugas pengantar'])
              </div>
            @endif
          @endforeach
          @if ($b->pengambilan && (in_array($b->pengambilan->status, ['baru', 'ditugaskan'], true) || $b->pengambilan->laporanMasalah->isNotEmpty()))
            @include('partials.form-laporan-pengambilan', ['pengambilan' => $b->pengambilan])
          @endif
          @php
            $permintaanUntukLaporan = $b->permintaan->first(fn ($permintaan) => $permintaan->status === 'disetujui');
          @endphp
          @if ($permintaanUntukLaporan && $b->pengambilan?->status === 'selesai' && $b->pengambilan->laporanMasalah->isEmpty())
            @include('partials.form-laporan-masalah', ['permintaan' => $permintaanUntukLaporan])
          @endif

          <div class="mt-2 flex gap-4 text-sm">
            @if ($b->verifikasi === 'disetujui' && $b->status === 'menunggu_ambil')
  <a href="/barang-saya/{{ $b->id }}/label" target="_blank" class="inline-flex items-center gap-1 text-green-800 font-semibold"><x-ikon nama="tag" class="w-3.5 h-3.5" /> Label QR</a>
  @if ($b->donasi_id)
    <a href="/donasi/{{ $b->donasi_id }}/label" target="_blank" class="inline-flex items-center gap-1 text-green-800 font-semibold"><x-ikon nama="tag" class="w-3.5 h-3.5" /> Semua label barang dalam donasi ini</a>
  @endif
@endif
            @if ($b->status !== 'ditarik' && in_array($b->verifikasi, ['menunggu', 'ditolak']))
              <a href="/barang-saya/{{ $b->id }}/ubah" class="inline-flex items-center gap-1 text-green-800 font-semibold">
                <x-ikon nama="edit" class="w-3.5 h-3.5" /> {{ $b->verifikasi === 'ditolak' ? 'Perbaiki & ajukan ulang' : 'Ubah' }}
              </a>
            @endif
            @if ($b->status === 'menunggu_ambil')
              <form method="POST" action="/barang-saya/{{ $b->id }}/tarik" data-konfirmasi="Tarik barang ini?">@csrf
                <button class="text-red-600">Tarik Barang</button>
              </form>
            @endif
          </div>
        </div>
      </div>
    @empty
      @if ($tanggalFilter)
        <p class="rounded-xl bg-white p-4 text-gray-500 dark:bg-gray-800">Belum ada barang yang dikirim pada tanggal {{ \Illuminate\Support\Carbon::parse($tanggalFilter)->locale('id')->translatedFormat('d F Y') }}. <a href="/barang-saya" class="font-semibold text-green-800">Tampilkan semua barang</a></p>
      @else
        <p class="text-gray-500">Kamu belum membagikan barang.</p>
      @endif
    @endforelse
  </div>
@include('partials.sukses')
@include('partials.interaksi')
@include('partials.notifikasi-toast')
</body>
</html>
