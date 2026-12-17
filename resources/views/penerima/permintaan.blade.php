@extends('layouts.situs')
@section('judul', 'Permintaan Saya - BerbagiYuk')
@section('isi')
  @php
    $label = [
      'menunggu'   => ['Menunggu persetujuan', 'bg-yellow-100 text-yellow-800'],
      'disetujui'  => ['Disetujui', 'bg-green-100 text-green-800'],
      'ditolak'    => ['Ditolak', 'bg-red-100 text-red-700'],
      'dibatalkan' => ['Dibatalkan', 'bg-gray-100 text-gray-600'],
    ];
    $aktif = $permintaan->whereIn('status', ['menunggu', 'disetujui'])->count();
  @endphp

  <div class="flex justify-between items-center">
    <h1 class="text-2xl font-extrabold">Permintaan Saya</h1>
    <span class="text-sm bg-white rounded-full shadow-sm px-3 py-1">Permintaan aktif: <b>{{ $aktif }}/3</b></span>
  </div>

  @if (session('status'))
    <div class="mt-4 bg-green-50 text-green-800 text-sm rounded-lg p-3">{{ session('status') }}</div>
  @endif

  <div class="mt-4 space-y-3">
    @forelse ($permintaan as $p)
      @php
        $t = $p->tugas;
        if ($p->status === 'menunggu') {
          $statusPersetujuan = 'aktif';
          $keteranganPersetujuan = 'Tim verifikasi sedang memeriksa permintaanmu. Barang ditahan sementara selama maksimal 24 jam.';
        } elseif ($p->status === 'disetujui') {
          $statusPersetujuan = 'selesai';
          $keteranganPersetujuan = 'Permintaan disetujui.';
        } elseif ($p->status === 'ditolak') {
          $statusPersetujuan = 'ditolak';
          $keteranganPersetujuan = $p->alasan_tolak ?: 'Permintaan tidak disetujui.';
        } else {
          $statusPersetujuan = 'dibatalkan';
          $keteranganPersetujuan = $p->alasan_tolak ?: 'Permintaan dibatalkan.';
        }

        $pengantaranSelesai = $p->status === 'disetujui' && $t && $t->status === 'selesai';
        $pengantaranDimulai = $p->status === 'disetujui' && $t && $t->status === 'ditugaskan';
        $kodeSerahTersedia = $p->status === 'disetujui' && $t && in_array($t->status, ['baru', 'ditugaskan'], true);
        $statusPengantaran = $p->status !== 'disetujui'
          ? 'menunggu'
          : ($pengantaranSelesai ? 'selesai' : 'aktif');
        $keteranganPengantaran = $pengantaranSelesai
          ? 'Pengantaran sudah selesai.'
          : ($pengantaranDimulai
            ? 'Petugas sedang mengantar barang.'
            : ($p->status === 'disetujui'
              ? 'Menunggu petugas mengambil tugas pengantaran.'
              : 'Menunggu persetujuan tim verifikasi.'));

        $statusTahapan = [
          ['judul' => 'Permintaan dikirim', 'keterangan' => 'Permintaanmu berhasil diajukan.', 'status' => 'selesai'],
          [
            'judul' => 'Persetujuan permintaan',
            'keterangan' => $keteranganPersetujuan,
            'status' => $statusPersetujuan,
            'oleh' => $p->status === 'menunggu'
              ? 'Tim verifikasi BerbagiYuk'
              : ($p->status === 'ditolak'
                ? 'Tim verifikasi BerbagiYuk'
                : ($p->status === 'dibatalkan'
                  ? ($p->barang->status === 'ditarik' ? 'Admin atau donatur' : 'Penerima')
                  : null)),
            'langkah' => $p->status === 'menunggu'
              ? 'Tunggu hasil pemeriksaan; kamu belum perlu melakukan apa pun. Jika belum diperiksa dalam 24 jam, permintaan berakhir dan barang tersedia lagi.'
              : ($p->status === 'ditolak'
                ? 'Baca alasan penolakan, lalu ajukan permintaan untuk barang lain bila masih membutuhkan.'
                : ($p->status === 'dibatalkan' ? 'Permintaan ini sudah berakhir; kamu bisa mengajukan permintaan lain.' : null)),
          ],
          [
            'judul' => 'Pengantaran oleh petugas',
            'keterangan' => $keteranganPengantaran,
            'status' => $statusPengantaran,
            'oleh' => $p->status === 'disetujui' ? 'Petugas' : null,
            'langkah' => $p->status !== 'disetujui'
              ? null
              : ($pengantaranSelesai
                ? 'Pengantaran selesai; bukti serah terima bisa dilihat pada detail permintaan.'
                : ($pengantaranDimulai
                  ? 'Petugas sedang mengantar. Siapkan kode serah terima untuk diberikan saat barang diterima.'
                  : ($kodeSerahTersedia
                    ? 'Tunggu petugas mengambil tugas pengantaran. Kode sudah tersedia; berikan kepada petugas saat barang diterima.'
                    : 'Menunggu petugas mengambil tugas pengantaran. Kamu belum perlu melakukan apa pun.'))),
          ],
          [
            'judul' => 'Barang diterima',
            'keterangan' => $pengantaranSelesai ? 'Barang sudah sampai kepadamu.' : 'Menunggu barang diterima.',
            'status' => $pengantaranSelesai ? 'selesai' : 'menunggu',
            'oleh' => $pengantaranSelesai ? 'Penerima' : null,
            'langkah' => $pengantaranSelesai ? 'Kamu sudah mengonfirmasi barang diterima.' : null,
          ],
        ];
      @endphp
      <div id="permintaan-{{ $p->id }}" class="bg-white rounded-2xl shadow-sm p-4 flex gap-4">
        <div class="w-24 h-24 shrink-0 rounded-lg bg-gray-200 overflow-hidden">
          @if ($p->barang->foto)<img src="{{ \App\Support\Gambar::url($p->barang->foto) }}" class="w-full h-full object-cover">@endif
        </div>
        <div class="flex-1 space-y-1">
          <div class="flex justify-between items-start gap-2">
            <a href="/barang/{{ $p->barang->id }}" class="font-bold hover:text-green-800">{{ $p->barang->judul }}</a>
            <span class="text-xs px-2 py-0.5 rounded-full whitespace-nowrap {{ $label[$p->status][1] }}">{{ $label[$p->status][0] }}</span>
          </div>
          <div class="flex flex-wrap items-center gap-1 text-sm text-gray-500">
            <span>{{ $p->barang->kategori->nama }}
            @if ($p->status === 'disetujui' && $p->barang->jumlahLabel())
              · Donasi: {{ $p->barang->jumlahLabel() }} (diberikan utuh)
            @endif
            ·</span>
            <span class="inline-flex items-center gap-1"><x-ikon nama="lokasi" class="w-3.5 h-3.5 text-gray-400" /> {{ $p->barang->lokasi }}</span>
          </div>
          <p class="text-sm text-gray-600">“{{ $p->pesan }}”</p>
          <div class="mt-2">@include('partials.media-barang', ['barang' => $p->barang])</div>
          @if (in_array($p->status, ['ditolak', 'dibatalkan'], true) && $p->alasan_tolak)
            <p class="text-sm {{ $p->status === 'ditolak' ? 'text-red-600' : 'text-gray-600' }}"><b>{{ $p->status === 'ditolak' ? 'Alasan penolakan:' : 'Alasan pembatalan:' }}</b> {{ $p->alasan_tolak }}</p>
          @endif
          @include('partials.timeline-status', ['statusTahapan' => $statusTahapan])
          @if ($t?->petugas)
            @include('partials.kartu-petugas', ['petugas' => $t->petugas, 'judul' => 'Petugas pengantar'])
          @endif
          @if ($p->status === 'disetujui')
            @include('partials.form-laporan-masalah', ['permintaan' => $p])
          @endif
          @if ($p->status === 'disetujui')
  @if ($kodeSerahTersedia)
  <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3 space-y-1">
      {{ $pengantaranDimulai
        ? 'Petugas sedang mengantar barangmu. Sebutkan kode ini kepada petugas saat barang diterima:'
        : 'Permintaanmu sudah disetujui. Kode ini sudah tersedia; tunjukkan kepada petugas saat barang diantar:' }}
      <div class="text-2xl font-extrabold tracking-widest">{{ $t->kode_serah }}</div>
  </div>
  @elseif ($pengantaranSelesai)
    <div class="bg-green-50 text-green-800 text-sm rounded-lg p-3">Barang sudah kamu terima. Terima kasih!</div>
  @endif
@endif
          <div class="flex gap-4 text-xs text-gray-400 items-center pt-1">
            <span>diajukan {{ $p->created_at->locale('id')->diffForHumans() }}</span>
          </div>
          @if ($p->status === 'menunggu')
            <details class="pt-1 text-red-600" @if ($errors->has('alasan_batal')) open @endif>
              <summary class="w-fit cursor-pointer text-xs font-semibold">Batalkan permintaan</summary>
              <form method="POST" action="/permintaan-saya/{{ $p->id }}/batal" class="mt-2 max-w-xl space-y-2" data-konfirmasi="Batalkan permintaan ini?">@csrf
                <label for="alasan-batal-{{ $p->id }}" class="block text-xs font-medium text-gray-600">Alasan pembatalan wajib diisi</label>
                <textarea id="alasan-batal-{{ $p->id }}" name="alasan_batal" rows="2" minlength="5" maxlength="500" required placeholder="Contoh: sudah mendapatkan barang dari tempat lain" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800">{{ old('alasan_batal') }}</textarea>
                @error('alasan_batal') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white">Kirim alasan & batalkan</button>
              </form>
            </details>
          @endif
        </div>
      </div>
    @empty
      <p class="text-gray-500">Kamu belum mengajukan permintaan. <a href="/cari" class="text-green-800 font-semibold">Cari barang →</a></p>
    @endforelse
  </div>
@endsection
