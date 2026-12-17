@extends('admin.layout')
@section('judul', 'Riwayat Pengiriman')
@section('isi')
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

  <div class="flex gap-2 mb-4 text-sm">
    <a href="/admin/pengiriman?tab=selesai" class="px-4 py-2 rounded-full {{ $tab === 'selesai' ? 'bg-green-800 text-white font-semibold' : 'bg-white text-gray-600' }}">Terkirim</a>
    <a href="/admin/pengiriman?tab=berlangsung" class="px-4 py-2 rounded-full {{ $tab === 'berlangsung' ? 'bg-green-800 text-white font-semibold' : 'bg-white text-gray-600' }}">Berlangsung</a>
    <a href="/admin/pengiriman?tab=terlambat" class="px-4 py-2 rounded-full {{ $tab === 'terlambat' ? 'bg-red-700 text-white font-semibold' : 'bg-white text-gray-600' }}">Jemput terlambat</a>
    <a href="/admin/pengiriman?tab=pengambilan" class="px-4 py-2 rounded-full {{ $tab === 'pengambilan' ? 'bg-green-800 text-white font-semibold' : 'bg-white text-gray-600' }}">Bukti Pengambilan</a>
    <a href="/admin/pengiriman?tab=ditinjau" class="px-4 py-2 rounded-full {{ $tab === 'ditinjau' ? 'bg-red-700 text-white font-semibold' : 'bg-white text-gray-600' }}">Perlu Ditinjau</a>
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

  @if ($tab === 'terlambat')
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
      <b>Penjemputan terlambat:</b> tugas belum selesai diambil lebih dari 2 jam sejak diterima petugas. Hubungi petugas dulu; permintaan pengalihan baru dapat dikirim setelah 30 menit.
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
              <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">Belum dijemput · {{ $pengambilan->ditugaskan_at->locale('id')->diffForHumans() }}</span>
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
        <p class="rounded-2xl bg-white p-5 text-sm text-gray-500">Tidak ada penjemputan yang melewati batas 2 jam.</p>
      @endforelse
    </div>
  @elseif ($tab === 'ditinjau')
    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
      <table class="w-full text-sm">
        <thead class="border-b text-left text-xs text-gray-500">
          <tr><th class="p-3">Dilaporkan</th><th class="p-3">Barang</th><th class="p-3">Donatur</th><th class="p-3">Petugas</th><th class="p-3">Alasan</th><th class="p-3">Tindakan</th></tr>
        </thead>
        <tbody>
          @forelse ($daftar as $pengambilan)
            @php $barangDitinjau = $pengambilan->barang; @endphp
            <tr class="border-b align-top last:border-0">
              <td class="whitespace-nowrap p-3">{{ $pengambilan->dilaporkan_at?->locale('id')->translatedFormat('d M Y') ?? '—' }}<div class="text-xs text-gray-400">{{ $pengambilan->dilaporkan_at?->format('H:i') }}</div></td>
              <td class="p-3"><div class="font-semibold">{{ $barangDitinjau->judul }}</div><div class="text-xs text-gray-500">{{ $barangDitinjau->kategori->nama }}@if ($barangDitinjau->jumlahLabel()) · {{ $barangDitinjau->jumlahLabel() }}@endif</div></td>
              <td class="p-3">{{ $barangDitinjau->user->name }}</td>
              <td class="p-3">{{ $pengambilan->petugas->name ?? '—' }}</td>
              <td class="max-w-sm p-3 text-gray-700">{{ $pengambilan->alasan_pemeriksaan }}</td>
              <td class="p-3">
                <form method="POST" action="/admin/pengambilan/{{ $pengambilan->id }}/lanjutkan" data-konfirmasi="Setelah ditinjau, kembalikan barang ini ke antrean pengambilan petugas?">
                  @csrf
                  <button class="whitespace-nowrap rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800">Kembalikan ke antrean</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="p-4 text-gray-500">Tidak ada pengambilan yang menunggu tinjauan.</td></tr>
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
                  <a target="_blank" rel="noopener" href="/bukti/{{ $t->id }}/serah" class="block w-16 text-center font-semibold text-green-800">
                    <img src="/bukti/{{ $t->id }}/serah" alt="Foto bukti serah terima {{ $b->judul }}" loading="lazy" class="h-14 w-16 rounded-lg border border-gray-200 object-cover">
                    <span class="mt-1 block">Serah terima</span>
                  </a>
                @endif
                @if (! $b->pengambilan?->foto_ambil && ! $t->foto_ambil && ! $t->foto_serah)
                  <span class="text-gray-400">Belum ada bukti</span>
                @endif
              </div>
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
@endsection
