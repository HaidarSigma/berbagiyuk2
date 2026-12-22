@extends('admin.layout')
@section('judul', 'Riwayat Pengiriman')
@section('isi')
  <style>
    @keyframes pengiriman-tab-geser {
      from { opacity: 0; transform: translateX(16px); }
      to { opacity: 1; transform: translateX(0); }
    }
    .admin-tab-slide { animation: pengiriman-tab-geser .28s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
      .admin-tab-slide { animation: none; }
    }
  </style>
  @php
    $label = [
      'baru'       => ['Belum diambil petugas', 'bg-yellow-100 text-yellow-800'],
      'ditugaskan' => ['Menuju donatur', 'bg-blue-100 text-blue-800'],
      'diambil'    => ['Menuju penerima', 'bg-indigo-100 text-indigo-800'],
    ];
    $durasi = fn ($m) => $m === null ? '-' : (intdiv((int) $m, 60) > 0 ? intdiv((int) $m, 60).' j ' : '').((int) $m % 60).' m';
    $kartu = [
      ['Total terkirim', $total, 'centang-lingkaran', 'bg-green-100 text-green-700'],
      ['Terkirim bulan ini', $bulanIni, 'kalender', 'bg-blue-100 text-blue-700'],
      ['Rata-rata durasi', $durasi($rata), 'jam', 'bg-purple-100 text-purple-700'],
      ['Sedang berlangsung', $berlangsung, 'truk', 'bg-yellow-100 text-yellow-700'],
    ];
  @endphp

  <div class="admin-tab-slide">
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    @foreach ($kartu as [$nama, $nilai, $ic, $warna])
      <div class="bg-white rounded-2xl p-4 shadow-sm">
        <div class="w-10 h-10 rounded-xl {{ $warna }} flex items-center justify-center"><x-ikon :nama="$ic" class="w-5 h-5" /></div>
        <div class="text-2xl font-extrabold mt-3">{{ $nilai }}</div>
        <div class="text-xs text-gray-500">{{ $nama }}</div>
      </div>
    @endforeach
  </div>

  @if ($errors->any())
    <div class="mb-4 bg-red-50 text-red-700 text-sm rounded-lg p-3">@foreach (array_unique($errors->all()) as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif
  @if (session('error'))
    <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
  @endif
  @if (session('status'))
    <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
  @endif

  <div class="mb-4">
    <nav aria-label="Filter status pengiriman" data-tab-rail="admin-pengiriman" class="by-tab-rail">
      <span class="by-tab-hover" aria-hidden="true"></span>
      <span class="by-tab-indikator" aria-hidden="true"></span>
      <a href="/admin/pengiriman?tab=selesai" class="by-tab-link {{ $tab === 'selesai' ? 'is-active' : '' }}">Terkirim</a>
      <a href="/admin/pengiriman?tab=berlangsung" class="by-tab-link {{ $tab === 'berlangsung' ? 'is-active' : '' }}">Berlangsung</a>
      <a href="/admin/pengiriman?tab=rencana-jemput" class="by-tab-link {{ $tab === 'rencana-jemput' ? 'is-active' : '' }}">Rencana Jemput</a>
      <a href="/admin/pengiriman?tab=terlambat" class="by-tab-link is-danger {{ $tab === 'terlambat' ? 'is-active' : '' }}">Jemput terlambat @if ($jemputTerlambat > 0)<span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">{{ $jemputTerlambat }}</span>@endif</a>
      <a href="/admin/pengiriman?tab=pengambilan" class="by-tab-link {{ $tab === 'pengambilan' ? 'is-active' : '' }}">Bukti Pengambilan</a>
      <a href="/admin/pengiriman?tab=ditinjau" class="by-tab-link {{ $tab === 'ditinjau' ? 'is-active' : '' }}">Perlu Ditinjau</a>
      <a href="/admin/pengiriman?tab=pengantaran-gagal" class="by-tab-link {{ $tab === 'pengantaran-gagal' ? 'is-active' : '' }}">Pengantaran gagal</a>
    </nav>
  </div>

  <form method="GET" class="bg-white rounded-2xl shadow-sm p-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-5">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari barang, donatur, atau penerima..." class="lg:col-span-2 border rounded-lg px-3 py-2 text-sm">
    <select name="petugas" class="border rounded-lg px-3 py-2 text-sm">
      <option value="">Semua petugas</option>
      @foreach ($petugas as $p)<option value="{{ $p->id }}" @selected(request('petugas') == $p->id)>{{ $p->name }}</option>@endforeach
    </select>
    <input type="date" name="dari" value="{{ request('dari') }}" class="border rounded-lg px-3 py-2 text-sm" title="Dari tanggal">
    <input type="date" name="sampai" value="{{ request('sampai') }}" class="border rounded-lg px-3 py-2 text-sm" title="Sampai tanggal">
    <div class="flex gap-2">
      <button class="flex-1 bg-green-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Terapkan</button>
      <a href="/admin/pengiriman?tab={{ $tab }}" class="border rounded-lg px-3 py-2 text-sm text-gray-600">Reset</a>
    </div>
  </form>

  @if ($tab === 'selesai')
    <div class="flex justify-end mb-2">
      <a href="/admin/pengiriman/ekspor?{{ http_build_query(request()->only('q', 'petugas', 'dari', 'sampai')) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-green-800"><x-ikon nama="unduh" class="w-4 h-4" /> Ekspor CSV</a>
    </div>
  @endif

  @if ($tab === 'pengantaran-gagal')
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900">
      <b>Pengantaran belum berhasil.</b> Barang tetap dialokasikan untuk penerima yang sama sampai admin mengonfirmasi jadwal baru. Jika penyaluran harus dihentikan, gunakan penarikan barang.
    </div>
    <div class="space-y-4">
      @forelse ($daftar as $t)
        @php
          $barangGagal = $t->permintaan->barang;
          $penerimaGagal = $t->permintaan->penerima;
        @endphp
        <article class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm">
          <div class="grid gap-5 p-4 md:p-5 xl:grid-cols-[minmax(0,1fr)_minmax(300px,0.8fr)]">
            <div class="min-w-0 space-y-3">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu keputusan admin</span>
                <span class="text-xs text-gray-500">Dilaporkan {{ $t->pengantaran_dilaporkan_at?->locale('id')->diffForHumans() ?? '—' }}</span>
              </div>
              <div>
                <h3 class="text-lg font-bold text-gray-900">{{ $barangGagal->judul }}</h3>
                <p class="text-sm text-gray-500">{{ $barangGagal->kategori->nama }}@if ($barangGagal->jumlahLabel()) · {{ $barangGagal->jumlahLabel() }}@endif</p>
              </div>
              <div class="grid gap-3 rounded-xl bg-gray-50 p-3 text-sm sm:grid-cols-2">
                <div><div class="text-xs font-semibold uppercase tracking-wide text-gray-400">Penerima</div><div class="font-semibold text-gray-800">{{ $penerimaGagal->name }}</div><div class="text-gray-500">{{ $penerimaGagal->no_hp ?: 'Nomor telepon belum tersedia' }}</div></div>
                <div><div class="text-xs font-semibold uppercase tracking-wide text-gray-400">Petugas</div><div class="font-semibold text-gray-800">{{ $t->petugas->name ?? '—' }}</div><div class="text-gray-500">{{ $t->petugas->no_hp ?? 'Nomor telepon belum tersedia' }}</div></div>
              </div>
              <div class="rounded-xl border border-amber-100 p-3 text-sm">
                <div class="font-semibold text-gray-700">Alasan pengantaran belum berhasil</div>
                <p class="mt-1 whitespace-pre-line leading-relaxed text-gray-600">{{ $t->alasan_pengantaran_gagal }}</p>
              </div>
              @if ($t->usulan_jadwal_ulang_at)
                <p class="text-sm text-gray-600">Usulan petugas: <b>{{ $t->usulan_jadwal_ulang_at->locale('id')->translatedFormat('l, d F Y H:i') }}</b></p>
              @endif
            </div>
            <div class="space-y-4 rounded-xl bg-gray-50 p-4">
              <form method="POST" action="/admin/pengiriman/{{ $t->id }}/jadwalkan-ulang?tab=pengantaran-gagal" class="space-y-3">
                @csrf
                <div>
                  <label for="jadwal-ulang-{{ $t->id }}" class="mb-1 block text-sm font-semibold text-gray-800">Jadwal pengantaran baru</label>
                  <input id="jadwal-ulang-{{ $t->id }}" type="datetime-local" name="jadwal_ulang_at" value="{{ $t->usulan_jadwal_ulang_at?->format('Y-m-d\\TH:i') }}" required class="w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100">
                </div>
                <p class="text-xs leading-relaxed text-gray-500">Konfirmasi jadwal akan mengirim pemberitahuan ke penerima dan petugas. Barang tetap untuk penerima ini.</p>
                <button class="w-full rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">Konfirmasi jadwal ulang</button>
              </form>
              <details class="rounded-lg border border-red-200 bg-white p-3">
                <summary class="cursor-pointer text-sm font-semibold text-red-700">Hentikan penyaluran barang</summary>
                <form method="POST" action="/admin/pengiriman/{{ $t->id }}/tarik?tab=pengantaran-gagal" class="mt-3 space-y-2" data-konfirmasi="Tarik barang ini dari penyaluran? Permintaan penerima akan dibatalkan dan barang masuk riwayat penarikan.">
                  @csrf
                  <label for="alasan-tarik-{{ $t->id }}" class="block text-xs font-medium text-gray-600">Alasan penarikan</label>
                  <textarea id="alasan-tarik-{{ $t->id }}" name="alasan_ditarik" rows="3" maxlength="500" required placeholder="Jelaskan alasan barang ditarik" class="w-full resize-y rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100"></textarea>
                  <button class="w-full rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">Tarik barang</button>
                </form>
              </details>
            </div>
          </div>
        </article>
      @empty
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center">
          <div class="font-semibold text-gray-700">Tidak ada pengantaran yang menunggu tinjauan</div>
          <p class="mt-1 text-sm text-gray-500">Laporan dari petugas akan muncul di sini.</p>
        </div>
      @endforelse
    </div>
  @elseif ($tab === 'rencana-jemput')
    <div class="mb-4 rounded-xl border border-violet-200 bg-violet-50 p-4 text-sm text-violet-950">
      <b>Aktivitas penjemputan:</b> petugas mengatur rencana waktunya di halaman Pengambilan. Jadwal dan aktivitas terakhir ditampilkan di sini; tugas tanpa jadwal tetap terlihat supaya admin bisa menindaklanjuti.
    </div>
    <div class="space-y-3">
      @forelse ($daftar as $pengambilan)
        @php
          $barangJemput = $pengambilan->barang;
          $petugasJemput = $pengambilan->petugas;
          $aktivitasTerakhir = $pengambilan->aktivitas_petugas;
          $labelAktivitas = [
            'pengambilan_ditugaskan' => 'Menerima tugas penjemputan',
            'rencana_pengambilan_diperbarui' => 'Memperbarui rencana penjemputan',
            'pengambilan_dilepas' => 'Melepas tugas penjemputan',
            'barang_diambil' => 'Mencatat barang sudah dijemput',
            'pengambilan_dihentikan_petugas' => 'Menghentikan dan melaporkan tugas',
            'pengalihan_pengambilan_disetujui_petugas' => 'Menyetujui pengalihan tugas',
            'pengalihan_pengambilan_ditolak_petugas' => 'Menolak pengalihan tugas',
          ];
          $jadwalLewat = $pengambilan->rencana_ambil_at?->isPast();
        @endphp
        <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
          <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(240px,0.75fr)] md:items-start">
            <div class="min-w-0 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $pengambilan->rencana_ambil_at ? ($jadwalLewat ? 'bg-amber-100 text-amber-900' : 'bg-violet-100 text-violet-900') : 'bg-gray-100 text-gray-700' }}">
                  {{ $pengambilan->rencana_ambil_at ? ($jadwalLewat ? 'Jadwal terlewati' : 'Terjadwal') : 'Belum ada jadwal' }}
                </span>
                <span class="text-xs text-gray-500">Tugas diterima {{ $pengambilan->ditugaskan_at?->locale('id')->diffForHumans() ?? '—' }}</span>
              </div>
              <h3 class="break-words text-lg font-bold text-gray-900 dark:text-white">{{ $barangJemput?->judul ?? 'Barang tidak tersedia' }}</h3>
              <p class="text-sm text-gray-600 dark:text-gray-300">{{ $barangJemput?->kategori?->nama }}@if ($barangJemput?->jumlahLabel()) · {{ $barangJemput->jumlahLabel() }}@endif · {{ $barangJemput?->lokasi }}</p>
              <div class="grid gap-2 rounded-xl bg-gray-50 p-3 text-sm dark:bg-gray-900 sm:grid-cols-2">
                <div><span class="block text-[11px] font-semibold uppercase tracking-wide text-gray-400">Petugas</span><span class="font-semibold">{{ $petugasJemput?->name ?? '—' }}</span>@if ($petugasJemput?->no_hp)<a class="ml-2 text-xs font-semibold text-blue-700" href="tel:{{ $petugasJemput->no_hp }}">Telepon</a>@endif</div>
                <div><span class="block text-[11px] font-semibold uppercase tracking-wide text-gray-400">Donatur</span><span class="font-semibold">{{ $barangJemput?->user?->name ?? '—' }}</span></div>
              </div>
            </div>
            <div class="space-y-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 dark:border-violet-900 dark:bg-violet-950/20">
              <div>
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-violet-700 dark:text-violet-300">Rencana petugas</span>
                @if ($pengambilan->rencana_ambil_at)
                  <span class="mt-1 block font-bold text-gray-900 dark:text-white">{{ $pengambilan->rencana_ambil_at->locale('id')->translatedFormat('l, d F Y · H:i') }}</span>
                  <span class="text-xs text-gray-500">{{ $pengambilan->rencana_ambil_at->diffForHumans() }}</span>
                @else
                  <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">Petugas belum mengisi waktu penjemputan.</span>
                @endif
              </div>
              <div class="border-t border-violet-200 pt-2 dark:border-violet-900">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500">Aktivitas terakhir</span>
                @if ($aktivitasTerakhir)
                  <span class="mt-1 block text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $labelAktivitas[$aktivitasTerakhir->aksi] ?? 'Memperbarui tugas' }}</span>
                  <span class="text-xs text-gray-500">{{ $aktivitasTerakhir->created_at?->locale('id')->diffForHumans() }}</span>
                  @if ($aktivitasTerakhir->keterangan)<p class="mt-1 break-words text-xs text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($aktivitasTerakhir->keterangan, 160) }}</p>@endif
                @else
                  <span class="mt-1 block text-xs text-gray-600 dark:text-gray-300">Tugas diterima {{ $pengambilan->ditugaskan_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}. Belum ada aktivitas lanjutan tercatat.</span>
                @endif
              </div>
            </div>
          </div>
        </article>
      @empty
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center">
          <div class="font-semibold text-gray-700">Belum ada penjemputan yang sedang ditangani</div>
          <p class="mt-1 text-sm text-gray-500">Tugas yang sudah diterima petugas akan muncul di sini.</p>
        </div>
      @endforelse
    </div>
  @elseif ($tab === 'terlambat')
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
      <b>Penjemputan terlambat:</b> waktu rencana yang diisi petugas sudah lewat, tetapi barang belum dijemput. Hubungi petugas dulu; permintaan pengalihan baru dapat dikirim setelah 30 menit.
    </div>
    <div class="space-y-3">
      @forelse ($daftar as $pengambilan)
        @php
          $barangTerlambat = $pengambilan->barang;
          $petugasTerlambat = $pengambilan->petugas;
          $pengalihanBisaDiminta = $pengambilan->admin_dihubungi_at && $pengambilan->admin_dihubungi_at->lte(now()->subMinutes(30));
        @endphp
        <article class="rounded-2xl border border-red-100 bg-white p-4 shadow-sm">
          <div class="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-center">
            <div class="space-y-1">
              <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">Jadwal terlewati · {{ $pengambilan->rencana_ambil_at->locale('id')->diffForHumans() }}</span>
              <p class="text-xs text-gray-500">Rencana petugas: {{ $pengambilan->rencana_ambil_at->locale('id')->translatedFormat('l, d F Y · H:i') }}</p>
              <h3 class="font-bold text-gray-900">{{ $barangTerlambat->judul }}</h3>
              <p class="text-sm text-gray-600">Donatur: {{ $barangTerlambat->user->name }} · {{ $barangTerlambat->lokasi }}</p>
              <p class="text-sm text-gray-700">Petugas: <b>{{ $petugasTerlambat->name }}</b> · {{ $petugasTerlambat->no_hp ?: 'Nomor telepon belum tersedia' }}</p>
              @if ($pengambilan->admin_dihubungi_at)
                <p class="text-xs text-gray-500">Admin menghubungi {{ $pengambilan->admin_dihubungi_at->locale('id')->diffForHumans() }}.</p>
              @endif
              @if ($pengambilan->status_pengalihan === 'menunggu')
                <p class="text-sm font-semibold text-amber-800">Menunggu keputusan petugas untuk melepas tugas.</p>
              @elseif ($pengambilan->status_pengalihan === 'ditolak')
                <p class="text-sm font-semibold text-gray-600">Petugas menolak pengalihan dan tetap memegang tugas.</p>
              @endif
            </div>
            <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
              @if ($petugasTerlambat->no_hp)
                <a href="tel:{{ $petugasTerlambat->no_hp }}" class="inline-flex justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Telepon petugas</a>
              @endif
              @if ($pengambilan->status_pengalihan !== 'menunggu')
                @if (! $pengalihanBisaDiminta)
                  <form method="POST" action="/admin/pengambilan/{{ $pengambilan->id }}/hubungi-petugas">@csrf
                    <button class="w-full rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">{{ $pengambilan->admin_dihubungi_at ? 'Hubungi lagi' : 'Tandai sudah dihubungi' }}</button>
                  </form>
                  @if ($pengambilan->admin_dihubungi_at)
                    <p class="text-center text-xs text-gray-500">Tunggu 30 menit sejak admin menghubungi petugas.</p>
                  @endif
                @else
                  <form method="POST" action="/admin/pengambilan/{{ $pengambilan->id }}/ajukan-pengalihan" data-konfirmasi="Minta petugas mengonfirmasi apakah tugas ini boleh dialihkan?">@csrf
                    <button class="w-full rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Minta persetujuan pengalihan</button>
                  </form>
                @endif
              @endif
            </div>
          </div>
        </article>
      @empty
        <p class="rounded-2xl bg-white p-5 text-sm text-gray-500">Tidak ada jadwal penjemputan yang terlewati saat ini.</p>
      @endforelse
    </div>
  @elseif ($tab === 'ditinjau')
    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
      <table class="w-full text-sm">
        <thead class="border-b text-left text-xs text-gray-500">
          <tr><th class="p-3">Dilaporkan</th><th class="p-3">Barang</th><th class="p-3">Donatur</th><th class="p-3">Petugas</th><th class="p-3">Hasil pemeriksaan</th><th class="p-3">Bukti</th><th class="p-3">Tindakan</th></tr>
        </thead>
        <tbody>
          @forelse ($daftar as $pengambilan)
            @php $barangDitinjau = $pengambilan->barang; @endphp
            <tr class="border-b align-top last:border-0">
              <td class="whitespace-nowrap p-3">{{ $pengambilan->dilaporkan_at?->locale('id')->translatedFormat('d M Y') ?? '—' }}<div class="text-xs text-gray-400">{{ $pengambilan->dilaporkan_at?->format('H:i') }}</div></td>
              <td class="p-3"><div class="font-semibold">{{ $barangDitinjau->judul }}</div><div class="text-xs text-gray-500">{{ $barangDitinjau->kategori->nama }}@if ($barangDitinjau->jumlahLabel()) · {{ $barangDitinjau->jumlahLabel() }}@endif</div></td>
              <td class="p-3">{{ $barangDitinjau->user->name }}</td>
              <td class="p-3">{{ $pengambilan->petugas->name ?? '—' }}</td>
              <td class="max-w-sm p-3 text-gray-700">
                @if ($pengambilan->status === 'selesai')
                  <p><b>Jumlah diterima:</b> {{ $pengambilan->jumlah_ditemukan ?? 'Belum dicatat' }} {{ $barangDitinjau->satuan }}</p>
                @endif
                <p class="mt-1 whitespace-pre-line">{{ $pengambilan->alasan_pemeriksaan }}</p>
              </td>
              <td class="p-3">
                @if ($pengambilan->foto_ambil)
                  <a target="_blank" rel="noopener" href="/bukti-pengambilan/{{ $pengambilan->id }}" class="block w-20 text-center text-xs font-semibold text-green-800"><img src="/bukti-pengambilan/{{ $pengambilan->id }}" alt="Bukti pemeriksaan {{ $barangDitinjau->judul }}" loading="lazy" class="h-16 w-20 rounded-lg border border-gray-200 object-cover"><span class="mt-1 block">Lihat foto</span></a>
                @else
                  <span class="text-xs text-gray-400">Belum ada</span>
                @endif
              </td>
              <td class="p-3">
                @if ($pengambilan->status === 'selesai')
                  <div class="min-w-44 space-y-2">
                    <form method="POST" action="/admin/pengambilan/{{ $pengambilan->id }}/terima-di-posko" data-konfirmasi="Setujui hasil pemeriksaan? Jumlah di katalog akan disesuaikan dengan jumlah yang diterima.">@csrf<button class="w-full rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800">Setujui masuk posko</button></form>
                    <details class="rounded-lg border border-red-200 p-2">
                      <summary class="cursor-pointer text-xs font-semibold text-red-700">Tarik barang</summary>
                      <form method="POST" action="/admin/barang/{{ $barangDitinjau->id }}/tarik" class="mt-2 space-y-2">@csrf<textarea name="alasan_ditarik" required maxlength="500" rows="3" class="w-full rounded border border-gray-300 px-2 py-1.5 text-xs" placeholder="Alasan penarikan">{{ $pengambilan->alasan_pemeriksaan }}</textarea><button class="w-full rounded-lg bg-red-700 px-3 py-2 text-xs font-semibold text-white">Konfirmasi penarikan</button></form>
                    </details>
                  </div>
                @else
                <form method="POST" action="/admin/pengambilan/{{ $pengambilan->id }}/lanjutkan" data-konfirmasi="Setelah ditinjau, kembalikan barang ini ke antrean pengambilan petugas?">
                  @csrf
                  <button class="whitespace-nowrap rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800">Kembalikan ke antrean</button>
                </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="p-4 text-gray-500">Tidak ada pengambilan yang menunggu tinjauan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @elseif ($tab === 'pengambilan')
    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
      <table class="w-full text-sm">
        <thead class="border-b text-left text-xs text-gray-500">
          <tr><th class="p-3">Diambil</th><th class="p-3">Barang</th><th class="p-3">Donatur</th><th class="p-3">Petugas</th><th class="p-3">Foto bukti</th></tr>
        </thead>
        <tbody>
          @forelse ($daftar as $pengambilan)
            @php $barangAmbil = $pengambilan->barang; @endphp
            <tr class="border-b align-top last:border-0">
              <td class="whitespace-nowrap p-3">{{ $pengambilan->diambil_at?->locale('id')->translatedFormat('d M Y') ?? '—' }}<div class="text-xs text-gray-400">{{ $pengambilan->diambil_at?->format('H:i') }}</div></td>
              <td class="p-3"><div class="font-semibold">{{ $barangAmbil->judul }}</div><div class="text-xs text-gray-500">{{ $barangAmbil->kategori->nama }}@if ($barangAmbil->jumlahLabel()) · {{ $barangAmbil->jumlahLabel() }}@endif</div></td>
              <td class="p-3">{{ $barangAmbil->user->name }}</td>
              <td class="p-3">{{ $pengambilan->petugas->name ?? '—' }}</td>
              <td class="p-3">
                <a target="_blank" rel="noopener" href="/bukti-pengambilan/{{ $pengambilan->id }}" class="block w-20 text-center text-xs font-semibold text-green-800">
                  <img src="/bukti-pengambilan/{{ $pengambilan->id }}" alt="Foto bukti petugas mengambil {{ $barangAmbil->judul }}" loading="lazy" class="h-16 w-20 rounded-lg border border-gray-200 object-cover">
                  <span class="mt-1 block">Lihat foto</span>
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="p-4 text-gray-500">Belum ada foto bukti pengambilan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @else
  <div class="bg-white rounded-2xl shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-gray-500 border-b">
        <tr>
          <th class="p-3">{{ $tab === 'selesai' ? 'Selesai' : 'Status' }}</th>
          <th class="p-3">Barang</th>
          <th class="p-3">Donatur → Penerima</th>
          <th class="p-3">Petugas</th>
          <th class="p-3">{{ $tab === 'selesai' ? 'Durasi' : 'Sejak' }}</th>
          <th class="p-3">Bukti</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($daftar as $t)
          @php
            $b = $t->permintaan->barang;
            $sejak = $t->diambil_at ?? $t->ditugaskan_at ?? $t->created_at;
            $telat = $t->status === 'baru' && $t->created_at->lt(now()->subDay());
          @endphp
          <tr class="border-b last:border-0 align-top">
            <td class="p-3 whitespace-nowrap">
              @if ($tab === 'selesai')
                {{ $t->selesai_at->locale('id')->translatedFormat('d M Y') }}
                <div class="text-xs text-gray-400">{{ $t->selesai_at->format('H:i') }}</div>
              @else
                <span class="text-xs px-2 py-0.5 rounded-full {{ $label[$t->status][1] }}">{{ $label[$t->status][0] }}</span>
              @endif
            </td>
            <td class="p-3">
              <div class="font-semibold">{{ $b->judul }}</div>
              <div class="text-xs text-gray-500">{{ $b->kategori->nama }}@if ($b->jumlahLabel()) · {{ $b->jumlahLabel() }}@endif</div>
              @if ($b->donasi?->kebutuhanMendesak)
                <div class="text-xs font-semibold text-orange-800">Kampanye: {{ $b->donasi->kebutuhanMendesak->judul }}</div>
              @endif
              @if ($t->catatan)<div class="text-xs text-gray-500 mt-1">Catatan: {{ $t->catatan }}</div>@endif
            </td>
            <td class="p-3 text-xs space-y-0.5">
              <div class="flex items-center gap-1"><x-ikon nama="naik" class="w-3.5 h-3.5 text-gray-400" /> <span>{{ $b->user->name }} <span class="text-gray-400">({{ $b->lokasi }})</span></span></div>
              <div class="flex items-center gap-1"><x-ikon nama="turun" class="w-3.5 h-3.5 text-green-700" /> <span>{{ $t->permintaan->penerima->name }}</span></div>
            </td>
            <td class="p-3">{{ $t->petugas->name ?? '-' }}</td>
            <td class="p-3 whitespace-nowrap {{ $telat ? 'text-red-600 font-semibold' : '' }}">
              @if ($tab === 'selesai')
                {{ $durasi($t->ditugaskan_at && $t->selesai_at ? $t->ditugaskan_at->diffInMinutes($t->selesai_at) : null) }}
              @else
                {{ $sejak->locale('id')->diffForHumans() }}
              @endif
            </td>
              <td class="p-3 text-xs">
              <div class="flex flex-wrap gap-2">
                @if ($b->pengambilan?->foto_ambil)
                  <a target="_blank" rel="noopener" href="/bukti-pengambilan/{{ $b->pengambilan->id }}" class="block w-16 text-center font-semibold text-green-800">
                    <img src="/bukti-pengambilan/{{ $b->pengambilan->id }}" alt="Foto bukti petugas mengambil {{ $b->judul }}" loading="lazy" class="h-14 w-16 rounded-lg border border-gray-200 object-cover">
                    <span class="mt-1 block">Pengambilan</span>
                  </a>
                @elseif ($t->foto_ambil)
                  <a target="_blank" rel="noopener" href="/bukti/{{ $t->id }}/ambil" class="block w-16 text-center font-semibold text-green-800">
                    <img src="/bukti/{{ $t->id }}/ambil" alt="Foto bukti pengambilan {{ $b->judul }}" loading="lazy" class="h-14 w-16 rounded-lg border border-gray-200 object-cover">
                    <span class="mt-1 block">Pengambilan</span>
                  </a>
                @endif
                @if ($t->foto_serah)
                  @foreach ($t->fotoSerahSemua() as $indeksFoto => $pathFoto)
                    <a target="_blank" rel="noopener" href="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" class="block w-16 text-center font-semibold text-green-800">
                      <img src="/bukti/{{ $t->id }}/serah?foto={{ $indeksFoto }}" alt="Foto bukti serah terima {{ $b->judul }} nomor {{ $indeksFoto + 1 }}" loading="lazy" class="h-14 w-16 rounded-lg border border-gray-200 object-cover">
                      <span class="mt-1 block">Serah {{ $indeksFoto + 1 }}</span>
                    </a>
                  @endforeach
                @endif
                @if (! $b->pengambilan?->foto_ambil && ! $t->foto_ambil && ! $t->foto_serah)
              <span class="text-gray-400">Belum ada bukti</span>
                @endif
              </div>
              @if ($t->foto_serah && $t->status_bukti_serah === 'menunggu_tinjauan')
                <div class="mt-3 min-w-56 space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-3">
                  <div class="font-semibold text-amber-900">Foto menunggu tinjauan</div>
                  <form method="POST" action="/admin/pengiriman/{{ $t->id }}/foto-serah/setujui" data-konfirmasi="Setujui foto bukti serah terima ini?">
                    @csrf
                    <button class="w-full rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800">Setujui bukti</button>
                  </form>
                  <details class="rounded-lg border border-amber-200 bg-white p-2">
                    <summary class="cursor-pointer font-semibold text-amber-900">Minta foto ulang</summary>
                    <form method="POST" action="/admin/pengiriman/{{ $t->id }}/foto-serah/minta-ulang" class="mt-2 space-y-2">
                      @csrf
                      <textarea name="alasan" rows="2" maxlength="500" required placeholder="Jelaskan bagian foto yang perlu diperbaiki" class="w-full rounded-lg border border-gray-300 px-2.5 py-2 text-xs focus:border-amber-500 focus:outline-none"></textarea>
                      <button class="w-full rounded-lg border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-50">Kirim permintaan foto ulang</button>
                    </form>
                  </details>
                </div>
              @elseif ($t->status_bukti_serah === 'perlu_foto_ulang')
                <div class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">Menunggu petugas mengunggah foto ulang</div>
              @elseif ($t->foto_serah && $t->status_bukti_serah === 'disetujui')
                <div class="mt-2 text-xs font-semibold text-green-700">Bukti disetujui</div>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="p-4 text-gray-500">{{ $tab === 'selesai' ? 'Belum ada pengiriman yang selesai.' : 'Tidak ada tugas yang sedang berlangsung.' }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @endif
  <div class="mt-4">{{ $daftar->links() }}</div>
  </div>
@endsection
