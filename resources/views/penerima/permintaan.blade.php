@extends('layouts.situs')
@section('judul', 'Permintaan Saya - BerbagiYuk')
@section('isi')
  <style>
    .tanpa-penanda-ringkasan { list-style: none; }
    .tanpa-penanda-ringkasan::-webkit-details-marker { display: none; }
  </style>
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
        $dibatalkanSetelahDisetujui = $p->status === 'dibatalkan' && $t;
        $kodeSerahTersedia = $p->status === 'disetujui' && $t && in_array($t->status, ['baru', 'ditugaskan'], true);
        $statusPengantaran = $p->status !== 'dibatalkan' && $p->status !== 'disetujui'
          ? 'menunggu'
          : ($pengantaranSelesai ? 'selesai' : ($p->status === 'dibatalkan' ? 'dibatalkan' : 'aktif'));
        $keteranganPengantaran = $p->status === 'dibatalkan'
          ? ($dibatalkanSetelahDisetujui
            ? ($p->barang->status === 'diproses'
              ? 'Permintaan dibatalkan. Admin menahan barang sampai memastikan barang kembali ke posko dan masih layak dibagikan.'
              : ($p->barang->status === 'tersedia'
                ? 'Admin sudah memastikan barang kembali ke posko dan masih layak. Barang tersedia kembali di katalog.'
                : 'Admin sudah menghentikan penyaluran barang ini.'))
            : 'Permintaan dibatalkan sebelum disetujui.')
          : ($pengantaranSelesai
          ? 'Pengantaran sudah selesai.'
          : ($pengantaranDimulai
            ? 'Petugas sedang mengantar barang.'
            : ($p->status === 'disetujui'
              ? 'Menunggu petugas mengambil tugas pengantaran.'
              : 'Menunggu persetujuan tim verifikasi.')));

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
                  ? ($p->barang->status === 'diproses' ? 'Admin (meninjau barang)' : ($p->barang->status === 'ditarik' ? 'Admin atau donatur' : ($dibatalkanSetelahDisetujui ? 'Admin' : 'Penerima')))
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
          @if (filled($p->catatan_pengantaran))
            <div class="mt-2 rounded-lg border border-blue-100 bg-blue-50 p-3 text-sm">
              <div class="text-xs font-semibold text-blue-900">Catatan pengantaran untuk petugas</div>
              <p class="mt-1 whitespace-pre-line text-blue-900">{{ $p->catatan_pengantaran }}</p>
            </div>
          @endif
          <div class="mt-2">@include('partials.media-barang', ['barang' => $p->barang])</div>
          @if (in_array($p->status, ['ditolak', 'dibatalkan'], true) && $p->alasan_tolak)
            <p class="text-sm {{ $p->status === 'ditolak' ? 'text-red-600' : 'text-gray-600' }}"><b>{{ $p->status === 'ditolak' ? 'Alasan penolakan:' : 'Alasan pembatalan:' }}</b> {{ $p->alasan_tolak }}</p>
          @endif
          @include('partials.timeline-status', ['statusTahapan' => $statusTahapan])
          @if ($p->status === 'disetujui' && $t?->status === 'ditugaskan')
            @if ($t->perkiraan_tiba_mulai_at && $t->perkiraan_tiba_sampai_at)
              <div class="mt-3 rounded-xl border border-blue-100 bg-blue-50 p-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-blue-800">Perkiraan waktu tiba</div>
                <div class="mt-1 text-sm font-bold text-gray-900">{{ $t->perkiraan_tiba_mulai_at->locale('id')->translatedFormat('d F Y, H:i') }}–{{ $t->perkiraan_tiba_sampai_at->locale('id')->translatedFormat('d F Y, H:i') }}</div>
                <p class="mt-1 text-xs text-gray-600">Ini perkiraan dari petugas. Petugas akan memberi tahu jika waktunya berubah.</p>
              </div>
            @else
              <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600">Petugas sedang menyiapkan perkiraan waktu tiba.</div>
            @endif
          @endif
          @if ($p->status === 'disetujui' && $t?->petugas)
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
          @if ($p->status === 'menunggu' || ($p->status === 'disetujui' && $t && $t->status !== 'selesai'))
            <details class="pt-1 text-red-600" @if ($errors->has('alasan_batal')) open @endif>
              <summary class="tanpa-penanda-ringkasan w-fit cursor-pointer text-xs font-semibold">Batalkan permintaan</summary>
              <form method="POST" action="/permintaan-saya/{{ $p->id }}/batal" class="mt-2 max-w-xl space-y-2" data-konfirmasi="{{ $p->status === 'disetujui' ? 'Batalkan permintaan ini? Barang akan ditahan sampai admin memastikan sudah kembali ke posko dan masih layak.' : 'Batalkan permintaan ini?' }}">@csrf
                <label for="alasan-batal-{{ $p->id }}" class="block text-xs font-medium text-gray-600">Alasan pembatalan wajib diisi</label>
                <textarea id="alasan-batal-{{ $p->id }}" name="alasan_batal" rows="2" minlength="5" maxlength="500" required placeholder="Contoh: sudah mendapatkan barang dari tempat lain" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800">{{ old('alasan_batal') }}</textarea>
                @error('alasan_batal') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @if ($p->status === 'disetujui')
                  <p class="text-xs leading-relaxed text-amber-800">Jika petugas sudah membawa barang, admin akan menahan barang sampai barang kembali ke posko dan diperiksa.</p>
                @endif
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
