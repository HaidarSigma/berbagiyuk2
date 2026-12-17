@extends('layouts.situs')

@section('judul', 'Pusat Bantuan - BerbagiYuk')

@section('isi')
  <style>
    /* Paksa detail/FAQ card agar gelap saat tema gelap */
    html.dark details,
    html.dark .bg-white {
      background-color: #111a2c !important;
    }
    html.dark details summary,
    html.dark .text-gray-900,
    html.dark .text-gray-800,
    html.dark .text-black {
      color: #f3f4f6 !important;
    }
    html.dark details > :not(summary),
    html.dark .text-gray-600 {
      color: #cbd5e1 !important;
    }
    html.dark details,
    html.dark .border-gray-100,
    html.dark .border-gray-200,
    html.dark .border-gray-300 {
      border-color: #263249 !important;
    }
  </style>
  <div class="bantuan-page mx-auto max-w-5xl space-y-6">
    <section class="by-page-banner p-6 shadow-sm md:p-8">
      <span class="by-hero-badge">Panduan penggunaan</span>
      <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">Pusat Bantuan</h1>
      <p class="mt-3 max-w-3xl text-sm leading-relaxed text-gray-600 dark:text-gray-300 md:text-base">
        Pilih bagian yang sesuai dengan peranmu. Panduan ini menjelaskan langkah donasi, permintaan barang, dan laporan masalah.
      </p>
      <nav aria-label="Bagian panduan" class="mt-5 flex flex-wrap gap-2 text-sm">
        <a href="#donatur" class="rounded-full bg-white dark:bg-gray-800 px-3 py-1.5 font-semibold text-green-800 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20">Donatur</a>
        <a href="#penerima" class="rounded-full bg-white dark:bg-gray-800 px-3 py-1.5 font-semibold text-green-800 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20">Penerima</a>
        <a href="#laporan" class="rounded-full bg-white dark:bg-gray-800 px-3 py-1.5 font-semibold text-green-800 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20">Laporan masalah</a>
      </nav>
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800 p-5 shadow-sm md:p-6">
      <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">Pertanyaan umum</h2>
      <div class="mt-4 space-y-2">
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Apakah berbagi barang dikenai biaya?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Tidak, berbagi barang di sini gratis. Barang diberikan untuk membantu sesama dan tidak untuk diperjualbelikan.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Barang apa yang bisa dibagikan?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Barang harus sesuai kategori dan masih layak untuk digunakan penerima. Karena tiap jenis barang punya ketentuan yang berbeda, silakan baca <a href="/aturan" class="font-semibold text-green-800 dark:text-green-400 underline">Aturan Barang</a> sebelum mengisi formulir.</p>
        </details>
      </div>
    </section>

    <section id="donatur" class="scroll-mt-24 rounded-2xl border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800 p-5 shadow-sm md:p-6">
      <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">Untuk Donatur</h2>
      <div class="mt-4 space-y-2">
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Apa yang perlu disiapkan sebelum berbagi barang?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Siapkan nama dan keterangan barang, jumlahnya, serta lokasi pengambilan. Setiap barang perlu tiga foto (maksimal 2 MB per foto) dan satu video berdurasi maksimal 60 detik (maksimal 20 MB). Kalau barangmu makanan, siapkan juga tanggal kedaluwarsa dan cara penyimpanannya. Kamu bisa melihat ketentuan lengkap di <a href="/aturan" class="font-semibold text-green-800 dark:text-green-400 underline">Aturan Barang</a>.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Kenapa barang saya masih menunggu?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Setiap barang diperiksa dulu sebelum ditampilkan, jadi mungkin perlu menunggu sampai pemeriksaan selesai. Kamu bisa melihat perkembangannya di <a href="/barang-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Barang Saya</a>; sementara itu, kamu tidak perlu mengubah status barang sendiri.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Apa yang harus dilakukan jika barang ditolak?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Buka <a href="/barang-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Barang Saya</a> dan baca alasan yang diberikan. Setelah memperbaiki informasi atau mengganti lampiran yang diminta, pilih Perbaiki &amp; ajukan ulang agar barang diperiksa kembali.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Bisakah barang ditarik kembali?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Bisa, selama petugas belum menjemput barangnya. Setelah barang dibawa ke posko, tombol tarik tidak lagi tersedia karena barang sudah masuk ke proses penyaluran.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Di mana melihat bukti barang sudah dijemput atau diterima?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Semua ada di <a href="/barang-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Barang Saya</a>. Foto bukti penjemputan setiap barang akan muncul setelah petugas mencatat barang sudah diambil, lalu bukti serah terima muncul setelah barang sampai kepada penerima. Di halaman yang sama, kamu juga bisa membuka atau mencetak label QR barang.</p>
        </details>
      </div>
    </section>

    <section id="penerima" class="scroll-mt-24 rounded-2xl border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800 p-5 shadow-sm md:p-6">
      <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">Untuk Penerima</h2>
      <div class="mt-4 space-y-2">
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Dokumen apa yang perlu disiapkan?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Dokumennya mengikuti jenis penerima: misalnya SKTM untuk keluarga kurang mampu, bukti legalitas untuk yayasan, atau surat keterangan terdampak bencana. Untuk pelajar, kartu pelajar/mahasiswa dan SKTM perlu digabung dalam satu PDF. Berkas harus berformat JPG, PNG, atau PDF dan ukurannya maksimal 2 MB. Rincian sesuai pilihanmu akan muncul di formulir pendaftaran.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Kapan saya bisa mengajukan permintaan barang?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Kamu dapat mengajukan setelah akun penerima selesai diverifikasi. Maksimal ada tiga permintaanmu yang masih menunggu atau sudah disetujui; jika sudah penuh, tunggu salah satunya selesai atau batalkan permintaan yang masih menunggu. Barang yang ditujukan untuk kampanye bantuan disalurkan lewat jalur khusus, bukan katalog umum.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Kapan kode serah terima muncul?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Kode enam angka muncul di <a href="/permintaan-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Permintaan Saya</a> segera setelah permintaan disetujui. Kamu tidak perlu menunggu petugas menerima tugas pengantaran. Simpan kode itu dan sampaikan langsung kepada petugas saat barang benar-benar diserahkan kepadamu.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Apa yang harus dilakukan jika permintaan ditolak?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Buka <a href="/permintaan-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Permintaan Saya</a> untuk melihat alasannya. Permintaan yang ditolak tidak lagi dihitung sebagai permintaan aktif, jadi kamu tetap bisa mencari barang lain yang sesuai dengan kebutuhanmu.</p>
        </details>
      </div>
    </section>

    <section id="laporan" class="scroll-mt-24 rounded-2xl border border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-800 p-5 shadow-sm md:p-6">
      <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">Laporan Masalah</h2>
      <div class="mt-4 space-y-2">
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Bagaimana cara melaporkan masalah?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Kalau ada masalah dengan permintaan yang sudah disetujui, buka <a href="/barang-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Barang Saya</a> sebagai donatur atau <a href="/permintaan-saya" class="font-semibold text-green-800 dark:text-green-400 underline">Permintaan Saya</a> sebagai penerima, lalu pilih Laporkan masalah. Jelaskan apa yang terjadi supaya tim bisa menindaklanjutinya. Kamu juga boleh melampirkan satu foto (maksimal 2 MB) dan satu video (maksimal 20 MB).</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Bagaimana melihat perkembangan laporan?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Setelah laporan terkirim, nomor tiket dan statusnya muncul di halaman yang sama dengan permintaanmu. Kalau tim sudah memberi tanggapan, kamu bisa membacanya di sana juga. Jika laporan masih diproses, tunggu tanggapannya dulu sebelum mengirim laporan lain untuk permintaan tersebut.</p>
        </details>
        <details class="rounded-xl border border-gray-100 dark:border-gray-700 dark:bg-gray-800 px-4 py-3">
          <summary class="list-none cursor-pointer font-semibold text-sm text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">Isian saya hilang setelah unggahan gagal. Apa yang harus dilakukan?</summary>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Coba buka kembali formulir dari browser dan tab yang sama; isian berbagi barang, ubah barang, atau laporan masalah bisa dipulihkan selama sesi masih berlangsung. Demi keamanan, isi foto dan video tidak disimpan oleh fitur ini. Pilih ulang lampiran yang diminta sebelum mengirim formulir lagi.</p>
        </details>
      </div>
    </section>

    <section class="rounded-2xl border border-green-100 dark:border-green-800 bg-green-50 dark:bg-green-900/20 p-5 md:p-6">
      <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">Belum menemukan jawaban?</h2>
      <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Hubungi tim BerbagiYuk jika ada masalah akun atau proses yang belum tertangani.</p>
      <a href="mailto:ajhaidar92@gmail.com?subject=Bantuan%20BerbagiYuk"
         class="mt-4 inline-flex rounded-xl bg-green-800 dark:bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900 dark:hover:bg-green-600">
        Tanya lewat Email
      </a>
    </section>
  </div>
@endsection
