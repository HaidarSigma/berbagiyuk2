@extends('layouts.situs')

@section('judul', 'Privasi & Keamanan Data - BerbagiYuk')

@section('isi')
  <div class="mx-auto max-w-5xl space-y-5">
    <section class="by-page-banner p-6 md:p-8">
      <span class="by-hero-badge">Informasi untuk pengguna</span>
      <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900">Privasi &amp; Keamanan Data</h1>
      <p class="mt-3 max-w-3xl text-sm leading-relaxed text-gray-600 md:text-base">
        Kami menggunakan data untuk mengelola akun, memeriksa kelayakan, dan membantu barang sampai kepada penerima. Halaman ini menjelaskan data apa yang dipakai dan siapa yang dapat melihatnya.
      </p>
      <p class="mt-3 text-xs text-gray-500">Diperbarui 28 November 2026</p>
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm md:p-6">
      <h2 class="text-lg font-bold text-gray-900">Data yang digunakan</h2>
      <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-gray-600">
        <li><b>Data akun:</b> nama, email, nomor telepon, peran, dan informasi profil.</li>
        <li><b>Alamat dan lokasi:</b> alamat, desa/kelurahan, kecamatan, serta titik lokasi donatur atau penerima untuk membantu pengambilan dan pengantaran.</li>
        <li><b>Data donasi dan permintaan:</b> informasi barang, foto, video, kondisi, jumlah, tanggal kedaluwarsa untuk makanan, serta alasan permintaan.</li>
        <li><b>Verifikasi penerima:</b> jenis penerima, nama panti/yayasan jika relevan, dokumen pendukung, foto KTP yang jelas, serta foto wajah sambil memegang KTP yang diambil melalui kamera.</li>
        <li><b>Laporan dan bukti:</b> isi laporan, foto/video pendukung, tanggapan, dan foto bukti pengambilan atau serah terima.</li>
        <li><b>Keamanan layanan:</b> notifikasi dan catatan aktivitas penting, seperti perubahan status, akses dokumen, serta percobaan masuk.</li>
      </ul>
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm md:p-6">
      <h2 class="text-lg font-bold text-gray-900">Siapa yang dapat melihat data?</h2>
      <div class="mt-3 space-y-4 text-sm leading-relaxed text-gray-600">
        <div>
          <h3 class="font-semibold text-gray-800">Pengunjung situs</h3>
          <p>Barang yang sudah disetujui dapat tampil di halaman publik bersama informasi barang, foto, kondisi, dan area umum. Alamat lengkap, nomor telepon, titik lokasi persis, dokumen verifikasi, dan laporan tidak ditampilkan pada halaman barang publik.</p>
        </div>
        <div>
          <h3 class="font-semibold text-gray-800">Admin</h3>
          <p>Admin dapat melihat informasi yang diperlukan untuk memverifikasi barang dan penerima, mengelola permintaan, serta menangani laporan dan bukti terkait. Dokumen pendukung, foto KTP, dan foto wajah sambil memegang KTP hanya dapat dibuka admin untuk pemeriksaan verifikasi.</p>
        </div>
        <div>
          <h3 class="font-semibold text-gray-800">Petugas</h3>
          <p>Petugas melihat detail lokasi dan kontak yang diperlukan setelah mengambil tugas. Akses video barang, laporan, dan bukti dibatasi sesuai tugas atau keterlibatannya.</p>
        </div>
        <div>
          <h3 class="font-semibold text-gray-800">Pengguna yang terlibat</h3>
          <p>Donatur dan penerima dapat melihat status yang berkaitan dengan barang atau permintaan mereka. Foto bukti pengambilan dan serah terima dapat dilihat donatur pemilik barang, admin, dan petugas terkait. Lampiran laporan hanya dapat dilihat pelapor, admin, dan petugas yang ditugaskan.</p>
        </div>
      </div>
    </section>

    <section class="grid gap-5 md:grid-cols-2">
      <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm md:p-6">
        <h2 class="text-lg font-bold text-gray-900">Perlindungan data</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-gray-600">
          <li>Nomor telepon, alamat, koordinat, dokumen verifikasi, kedua foto verifikasi penerima, dan rahasia autentikasi tertentu disimpan dalam bentuk terenkripsi.</li>
          <li>Kedua foto verifikasi dihapus dari penyimpanan aplikasi setelah admin memberi keputusan. Jika pengajuan ditolak, penerima perlu mengambil foto baru untuk mengajukan ulang.</li>
          <li>Kata sandi dan PIN tidak disimpan sebagai teks biasa.</li>
          <li>Dokumen, video, laporan, dan foto bukti disajikan melalui akses yang dibatasi berdasarkan peran atau keterlibatan.</li>
        </ul>
      </div>
      <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm md:p-6">
        <h2 class="text-lg font-bold text-gray-900">Pemulihan formulir</h2>
        <p class="mt-3 text-sm leading-relaxed text-gray-600">
          Isian formulir berbagi barang, ubah barang, dan laporan masalah dapat disimpan sementara di browser yang sedang digunakan agar bisa dipulihkan jika pengiriman gagal. Draf berlaku paling lama 6 jam selama sesi browser. Kata sandi dan isi berkas tidak disimpan; lampiran perlu dipilih ulang sebelum dikirim.
        </p>
      </div>
    </section>

    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm md:p-6">
      <h2 class="text-lg font-bold text-gray-900">Mengubah atau menghapus data</h2>
      <p class="mt-3 text-sm leading-relaxed text-gray-600">
        Kamu dapat memperbarui profil melalui menu Pengaturan. Donatur dan penerima juga dapat menghapus akun dari Pengaturan jika tidak ada proses donasi atau permintaan aktif yang menghalangi. Sebelum mengonfirmasi, baca ringkasan data yang akan dihapus di halaman tersebut. Salinan data pada cadangan sistem mengikuti masa simpan cadangan yang berlaku.
      </p>
      <p class="mt-3 text-sm leading-relaxed text-gray-600">
        Jangan membagikan kata sandi, PIN, atau kode serah terima kepada orang lain. Jika ada pertanyaan atau masalah terkait data, hubungi tim BerbagiYuk melalui email.
      </p>
      <a href="mailto:ajhaidar92@gmail.com?subject=Pertanyaan%20Privasi%20BerbagiYuk"
         class="mt-4 inline-flex rounded-xl bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-800">
        Hubungi lewat Email
      </a>
    </section>
  </div>
@endsection
