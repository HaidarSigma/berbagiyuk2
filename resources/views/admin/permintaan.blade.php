@extends('admin.layout')
@section('judul', 'Permintaan Masuk')
@section('isi')
  <div class="bg-green-50 rounded-2xl p-4 text-sm mb-5">
    <div class="font-semibold mb-1">Yang diperiksa</div>
    <ul class="list-disc ml-5 text-gray-600 space-y-0.5">
      <li>Alasan kebutuhan masuk akal dan sesuai jenis penerima</li>
      <li>Jika satu barang diminta banyak orang, pilih yang paling membutuhkan. Permintaan lain untuk barang itu otomatis ditolak</li>
    </ul>
  </div>

  <div class="space-y-4">
    @forelse ($permintaan as $p)
      @php $sama = $permintaan->where('barang_id', $p->barang_id)->count(); @endphp
      <div class="bg-white rounded-2xl shadow-sm p-4 flex flex-col lg:flex-row gap-4">
        <div class="lg:w-56 shrink-0 flex gap-3 lg:block">
          <div class="w-20 h-20 lg:w-full lg:h-32 rounded-xl bg-gray-200 overflow-hidden">
            @if ($p->barang->foto)<img src="{{ \App\Support\Gambar::url($p->barang->foto) }}" class="w-full h-full object-cover">@endif
          </div>
          <div class="lg:mt-2">
            <div class="font-bold text-sm">{{ $p->barang->judul }}</div>
            <div class="flex flex-wrap items-center gap-1 text-xs text-gray-500">
              <span>{{ $p->barang->kategori->nama }}@if ($p->barang->jumlahLabel()) · {{ $p->barang->jumlahLabel() }}@endif ·</span>
              <span class="inline-flex items-center gap-0.5"><x-ikon nama="lokasi" class="w-3.5 h-3.5 text-gray-400" /> {{ $p->barang->lokasi }}</span>
            </div>
            @if ($p->barang->donasi?->kebutuhanMendesak)
              <div class="text-xs font-semibold text-orange-800">Kampanye khusus: {{ $p->barang->donasi->kebutuhanMendesak->judul }}</div>
            @endif
            @if ($sama > 1)<div class="text-xs text-yellow-700 mt-1">{{ $sama }} peminta untuk barang ini</div>@endif
          </div>
        </div>

        <div class="flex-1 space-y-1">
          <div class="font-extrabold">{{ $p->penerima->name }}</div>
          <div class="mb-2">@include('partials.media-barang', ['barang' => $p->barang])</div>
          <span class="inline-block text-xs bg-green-100 text-green-800 px-2 py-0.5 rounded-full">{{ \App\Models\Barang::JENIS[$p->penerima->jenis_penerima] ?? '-' }}</span>
          <div class="flex items-center gap-1 text-sm text-gray-500"><x-ikon nama="telepon" class="w-3.5 h-3.5 text-gray-400" /> <span>{{ $p->penerima->no_hp }}</span></div>
          <div class="flex items-start gap-1 text-sm text-gray-600"><x-ikon nama="lokasi" class="w-4 h-4 text-gray-400 mt-0.5" /> <span>{{ $p->penerima->alamat }}</span></div>
          <p class="text-sm text-gray-700 bg-gray-50 rounded-lg p-3 mt-2">“{{ $p->pesan }}”</p>
          <div class="text-xs text-gray-400">diajukan {{ $p->created_at->locale('id')->diffForHumans() }}</div>
        </div>

        <div class="lg:w-64 space-y-2">
          <form method="POST" action="/admin/permintaan/{{ $p->id }}/setujui">@csrf
            <button class="w-full inline-flex items-center justify-center gap-1.5 bg-green-700 text-white py-2 rounded-lg text-sm font-semibold hover:bg-green-800"><x-ikon nama="cek" class="w-4 h-4" /> Setujui</button>
          </form>
          <form method="POST" action="/admin/permintaan/{{ $p->id }}/tolak" class="space-y-2">@csrf
            <textarea name="alasan_tolak" rows="2" required placeholder="Alasan penolakan (wajib)" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
            <button class="w-full inline-flex items-center justify-center gap-1.5 bg-red-600 text-white py-2 rounded-lg text-sm font-semibold hover:bg-red-700"><x-ikon nama="tutup" class="w-4 h-4" /> Tolak</button>
          </form>
        </div>
      </div>
    @empty
      <p class="text-gray-500">Tidak ada permintaan yang menunggu.</p>
    @endforelse
  </div>

  <section id="pembatalan-perlu-ditinjau" class="mt-8 scroll-mt-6">
    <div class="mb-3">
      <h2 class="text-lg font-extrabold text-gray-900">Pembatalan setelah disetujui</h2>
      <p class="mt-1 text-sm text-gray-600">Pastikan barang sudah kembali ke posko dan kondisinya masih layak sebelum mengembalikannya ke katalog. Selama belum diperiksa, barang tetap ditahan.</p>
    </div>
    <div class="space-y-3">
      @forelse ($pembatalanPerluDitinjau as $batal)
        <article class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm sm:p-5">
          <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu pemeriksaan barang</span>
                <span class="text-xs text-gray-500">Dibatalkan {{ $batal->updated_at->locale('id')->diffForHumans() }}</span>
              </div>
              <h3 class="font-bold text-gray-900">{{ $batal->barang->judul }}</h3>
              <p class="text-sm text-gray-600">Penerima: <b>{{ $batal->penerima->name }}</b></p>
              <p class="rounded-lg bg-gray-50 p-3 text-sm text-gray-700"><b>Alasan pembatalan:</b> {{ $batal->alasan_tolak }}</p>
              @if ($batal->tugas?->petugas)
                <div class="text-sm text-gray-600">Petugas sebelumnya: <b>{{ $batal->tugas->petugas->name }}</b>
                  @if ($batal->tugas->petugas->no_hp)
                    · <a class="font-semibold text-blue-700" href="tel:{{ $batal->tugas->petugas->no_hp }}">{{ $batal->tugas->petugas->no_hp }}</a>
                  @endif
                </div>
              @endif
            </div>
            <form method="POST" action="/admin/permintaan/{{ $batal->id }}/kembalikan-barang" data-konfirmasi="Pastikan barang sudah kembali ke posko dan masih layak. Setelah dikonfirmasi, barang tampil lagi di katalog untuk penerima lain.">
              @csrf
              <button class="w-full rounded-xl bg-green-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-green-800 lg:w-auto">Barang sudah di posko & layak</button>
            </form>
          </div>
        </article>
      @empty
        <p class="rounded-xl border border-dashed border-gray-300 bg-white p-4 text-sm text-gray-500">Tidak ada pembatalan setelah permintaan disetujui yang menunggu pemeriksaan.</p>
      @endforelse
    </div>
  </section>
@endsection
