@extends('layouts.situs')
@section('judul', 'Tentang Kami - BerbagiYuk')
@section('isi')
  @php
    $kontak = ['email' => 'ajhaidar92@gmail.com', 'telepon' => '0271-000000', 'alamat' => config('wilayah.nama').', Jawa Tengah'];

    $langkah = [
      ['hadiah', 'Bagikan barang', 'Kirim foto barang layak pakai dan titik penjemputannya.'],
      ['centang-lingkaran', 'Tim kami periksa', 'Barang dicek dulu kelayakannya sebelum tampil di beranda.'],
      ['cari', 'Ajukan kebutuhan', 'Penerima terverifikasi memilih barang dan menulis alasannya.'],
      ['hati-tangan', 'Salurkan yang tepat', 'Tim kami meninjau pengajuan agar bantuan tepat sasaran.'],
      ['truk', 'Petugas mengantar', 'Petugas menjemput barang lalu mengantarnya ke penerima.'],
    ];
    $peran = [
      ['Para Donatur', 'Berbagi barang layak pakai yang sudah jarang digunakan di rumah.'],
      ['Penerima Manfaat', 'Warga, keluarga, panti, atau korban bencana yang sudah terverifikasi.'],
      ['Petugas Lapangan', 'Menjemput dan mengantar barang langsung dengan bukti serah terima.'],
      ['Tim BerbagiYuk', 'Menjaga kelayakan barang, memverifikasi penerima, dan merawat kenyamanan platform.'],
    ];
    $komitmen = [
      'Barang dicek kelayakannya dulu sebelum tampil di beranda.',
      'Surat keterangan penerima dijaga kerahasiaannya oleh tim pemeriksa kami.',
      'Alamat dan nomor HP tidak dibuka ke publik; hanya terlihat petugas saat bertugas.',
      'Akun dilindungi verifikasi email, kata sandi kuat, dan PIN pribadi.',
      'Serah terima disahkan dengan kode konfirmasi penerima dan foto bukti.',
      'Seluruh penyaluran tercatat rapi agar tetap transparan.',
    ];
  @endphp

  <div class="space-y-10">
    <section class="by-page-banner p-8 md:p-12">
      <span class="by-hero-badge"><x-ikon nama="tunas" class="w-3.5 h-3.5" /> Tentang BerbagiYuk</span>
      <h1 class="mt-4 text-3xl md:text-4xl font-extrabold text-gray-900">Berbagi Sedikit, <span class="text-green-700">Berarti Banyak.</span></h1>
      <p class="mt-4 text-gray-600 max-w-2xl leading-relaxed">Barang layak pakai yang jarang terpakai di rumah bisa menemukan pemilik baru yang membutuhkan di sekitar {{ config('wilayah.nama') }}. Penjemputan dan pengantaran dibantu langsung oleh petugas kami agar berbagi terasa mudah dan aman.</p>
    </section>

    <section>
      <h2 class="text-xl font-extrabold mb-4">Bagaimana cara kerjanya?</h2>
      <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach ($langkah as $i => [$ic, $judul, $ket])
          <div data-scroll-reveal style="--reveal-delay: {{ min($i * 55, 220) }}ms" class="bg-white rounded-2xl shadow-sm p-5">
            <div class="w-10 h-10 rounded-xl bg-green-100 text-green-700 flex items-center justify-center"><x-ikon :nama="$ic" class="w-5 h-5" /></div>
            <div class="text-xs text-gray-400 mt-3">Langkah {{ $i + 1 }}</div>
            <div class="font-bold text-sm mt-0.5">{{ $judul }}</div>
            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">{{ $ket }}</p>
          </div>
        @endforeach
      </div>
    </section>

    <section class="grid lg:grid-cols-2 gap-6">
      <div>
        <h2 class="text-xl font-extrabold mb-4">Siapa saja yang terlibat?</h2>
        <div class="space-y-2.5">
          @foreach ($peran as $idx => [$nama, $ket])
            <div data-scroll-reveal style="--reveal-delay: {{ min($idx * 55, 165) }}ms" class="bg-white rounded-xl shadow-sm p-4 text-sm"><b>{{ $nama }}</b><p class="text-gray-500 text-xs mt-1 leading-relaxed">{{ $ket }}</p></div>
          @endforeach
        </div>
      </div>
      <div>
        <h2 class="text-xl font-extrabold mb-4">Komitmen keamanan dan privasi</h2>
        <div data-scroll-reveal style="--reveal-delay: 80ms" class="bg-green-50 rounded-2xl p-5">
          <ul class="space-y-2.5 text-sm text-gray-700 leading-relaxed">
            @foreach ($komitmen as $k)<li class="flex items-start gap-2.5"><x-ikon nama="cek" class="w-4 h-4 text-green-700 mt-0.5" /><span>{{ $k }}</span></li>@endforeach
          </ul>
        </div>
      </div>
    </section>

    <section data-scroll-reveal class="bg-white rounded-2xl shadow-sm p-6">
      <h2 class="text-xl font-extrabold">Wilayah layanan</h2>
      <p class="text-sm text-gray-600 mt-2 leading-relaxed">Saat ini BerbagiYuk melayani warga di area <b>{{ config('wilayah.nama') }}</b>. Penjemputan dan pengantaran barang dilakukan langsung di wilayah ini.</p>
    </section>

    <section data-scroll-reveal class="rounded-2xl border border-green-100 bg-green-50 p-6">
      <h2 class="text-xl font-extrabold">Butuh bantuan?</h2>
      <p class="mt-2 text-sm text-gray-600 leading-relaxed">Masih bingung cara berbagi atau mengajukan kebutuhan? Yuk, baca panduannya di Pusat Bantuan.</p>
      <a href="/bantuan" class="mt-4 inline-flex rounded-xl bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900">Buka Pusat Bantuan</a>
    </section>

    <section data-scroll-reveal class="by-page-banner p-6 text-sm space-y-2">
      <h2 class="text-lg font-extrabold text-gray-900 mb-2">Hubungi kami</h2>
      <div class="flex items-center gap-2 text-gray-700"><x-ikon nama="surat" class="w-4 h-4 text-green-700" /> <a href="mailto:{{ $kontak['email'] }}" class="hover:underline">{{ $kontak['email'] }}</a></div>
      <div class="flex items-center gap-2 text-gray-700"><x-ikon nama="telepon" class="w-4 h-4 text-green-700" /> <span>{{ $kontak['telepon'] }}</span></div>
      <div class="flex items-center gap-2 text-gray-700"><x-ikon nama="lokasi" class="w-4 h-4 text-green-700" /> <span>{{ $kontak['alamat'] }}</span></div>
    </section>
  </div>
@endsection
