@extends('admin.layout')
@section('judul', 'Verifikasi Penerima')
@section('isi')
  @php
    $jenis = ['keluarga_kurang_mampu' => 'Keluarga kurang mampu', 'panti_yayasan' => 'Panti asuhan / yayasan', 'korban_bencana' => 'Korban bencana', 'pelajar' => 'Pelajar'];
  @endphp

  <div class="bg-green-50 rounded-2xl p-4 text-sm mb-5">
    <div class="font-semibold mb-1">Yang diperiksa</div>
    <ul class="list-disc ml-5 text-gray-600 space-y-0.5">
      <li>Surat keterangan jelas terbaca dan dikeluarkan RT, kelurahan, atau lembaga</li>
      <li>Foto wajah dan kartu identitas terlihat jelas dalam satu gambar</li>
      <li>Nama dan alamat di surat sesuai dengan data pendaftaran</li>
      <li>Jenis penerima sesuai dengan isi surat</li>
    </ul>
  </div>

  <div class="space-y-4">
    @forelse ($penerima as $u)
      <div class="bg-white rounded-2xl shadow-sm p-4 flex flex-col lg:flex-row gap-4">
        <div class="flex-1 space-y-1">
          <div class="flex items-center gap-4">
            @if ($u->foto_profil)
              <a href="{{ \App\Support\Gambar::url($u->foto_profil) }}" target="_blank" rel="noopener" aria-label="Buka foto profil {{ $u->name }} ukuran penuh" title="Klik untuk membuka foto ukuran penuh" class="block h-16 w-16 shrink-0 cursor-zoom-in">
                <img src="{{ \App\Support\Gambar::url($u->foto_profil) }}" class="h-full w-full rounded-full border border-gray-200 object-cover" alt="Foto profil {{ $u->name }}">
              </a>
            @else
              <div class="w-16 h-16 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-gray-600 dark:text-gray-400 text-lg">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
            @endif
            <div class="space-y-1">
              <div class="font-extrabold">{{ $u->name }}</div>
              <span class="inline-block text-xs bg-green-100 text-green-800 px-2 py-0.5 rounded-full">{{ $jenis[$u->jenis_penerima] ?? '-' }}</span>
              @if ($u->nama_lembaga)
                <p class="text-sm font-semibold text-gray-700">{{ $u->nama_lembaga }}</p>
              @endif
            </div>
          </div>
          @if ($u->foto_verifikasi)
            <a href="/admin/penerima/{{ $u->id }}/foto-verifikasi" target="_blank" rel="noopener" class="block w-fit max-w-full pt-2">
              <img src="/admin/penerima/{{ $u->id }}/foto-verifikasi" class="h-40 w-64 max-w-full rounded-lg border border-gray-200 bg-gray-100 object-contain" alt="Foto verifikasi wajah dan kartu {{ $u->name }}">
              <span class="mt-1 block text-xs text-green-800">Buka foto verifikasi ukuran penuh →</span>
            </a>
          @else
            <p class="pt-2 text-sm font-semibold text-amber-700">Belum mengirim foto verifikasi wajah dan kartu.</p>
          @endif
          <div class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
            <span class="inline-flex items-center gap-1"><x-ikon nama="telepon" class="w-3.5 h-3.5 text-gray-400" /> {{ $u->no_hp }}</span>
            <span>·</span>
            <span class="inline-flex items-center gap-1"><x-ikon nama="surat" class="w-3.5 h-3.5 text-gray-400" /> {{ $u->email }}</span>
          </div>
          <div class="flex items-start gap-1 text-sm text-gray-600"><x-ikon nama="lokasi" class="w-4 h-4 text-gray-400 mt-0.5" /> <span>{{ $u->alamat }}</span></div>
          <div class="flex gap-4 pt-1 text-sm font-semibold text-green-800">
            @if ($u->dokumen)
              <a target="_blank" href="/admin/penerima/{{ $u->id }}/dokumen" class="inline-flex items-center gap-1"><x-ikon nama="dokumen" class="w-4 h-4" /> Lihat surat keterangan →</a>
            @else
              <span class="text-gray-400 font-normal">Belum ada surat</span>
            @endif
            @if ($u->latitude)
              <a target="_blank" href="https://www.google.com/maps?q={{ $u->latitude }},{{ $u->longitude }}" class="inline-flex items-center gap-1"><x-ikon nama="peta" class="w-4 h-4" /> Lihat lokasi →</a>
            @endif
          </div>
          <div class="text-xs text-gray-400">mendaftar {{ $u->created_at->locale('id')->diffForHumans() }}</div>
        </div>

        <div class="lg:w-64 space-y-2">
          @if ($u->foto_verifikasi)
            <form method="POST" action="/admin/penerima/{{ $u->id }}/setujui">@csrf
              <button class="w-full inline-flex items-center justify-center gap-1.5 bg-green-700 text-white py-2 rounded-lg text-sm font-semibold hover:bg-green-800"><x-ikon nama="cek" class="w-4 h-4" /> Setujui</button>
            </form>
            <form method="POST" action="/admin/penerima/{{ $u->id }}/tolak" class="space-y-2">@csrf
              <textarea name="alasan_tolak_penerima" rows="2" required placeholder="Alasan penolakan (wajib)" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
              <button class="w-full inline-flex items-center justify-center gap-1.5 bg-red-600 text-white py-2 rounded-lg text-sm font-semibold hover:bg-red-700"><x-ikon nama="tutup" class="w-4 h-4" /> Tolak</button>
            </form>
          @else
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Keputusan tersedia setelah foto verifikasi dikirim.</p>
          @endif
        </div>
      </div>
    @empty
      <p class="text-gray-500">Tidak ada penerima yang menunggu verifikasi.</p>
    @endforelse
  </div>
@endsection