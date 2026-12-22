<?php

use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminBarangController;
use App\Http\Controllers\AdminBeritaController;
use App\Http\Controllers\AdminKebutuhanController;
use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AdminLogController;
use App\Http\Controllers\AdminPenerimaController;
use App\Http\Controllers\AdminPenggunaController;
use App\Http\Controllers\AdminPengirimanController;
use App\Http\Controllers\AdminPeringatanController;
use App\Http\Controllers\AdminPermintaanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\CspController;
use App\Http\Controllers\DemoNikController;
use App\Http\Controllers\DonaturBarangController;
use App\Http\Controllers\KebutuhanController;
use App\Http\Controllers\KedaluwarsaController;
use App\Http\Controllers\LaporanMasalahController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\LupaController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PenerimaController;
use App\Http\Controllers\PenerimaVerifikasiController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PermintaanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PetugasLaporanController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\StatusNotifikasiController;
use App\Http\Controllers\TotpController;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\NotifikasiAdmin;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ---------- Laporan CSP ----------
Route::post('/csp-laporan', [CspController::class, 'laporan'])->middleware('throttle:30,1,csp');

// ---------- Publik ----------
Route::view('/tentang', 'tentang');
Route::view('/aturan', 'aturan');
Route::view('/privasi', 'privasi');
Route::view('/bantuan', 'bantuan');
Route::get('/kebutuhan', [KebutuhanController::class, 'index']);
Route::get('/', [BerandaController::class, 'index']);
Route::get('/cari', [BarangController::class, 'index']);
Route::get('/barang/{barang}', [BarangController::class, 'show']);
Route::get('/berita', [BeritaController::class, 'index']);
Route::get('/berita/{berita}', [BeritaController::class, 'show']);
Route::get('/media/gambar', [MediaController::class, 'gambar'])->name('media.gambar');

// ---------- Akun ----------
Route::get('/daftar', [AuthController::class, 'formDaftar']);
Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:10,1,daftar');
Route::get('/daftar/verifikasi-nik-demo', [DemoNikController::class, 'verifikasi'])
    ->middleware('throttle:10,1,nik-demo')
    ->name('daftar.verifikasi-nik-demo');
Route::get('/lokasi/cari', [LokasiController::class, 'cari'])->middleware('throttle:10,1,lokasi-cari');
Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle.login');
Route::post('/keluar', [AuthController::class, 'keluar']);

Route::get('/lupa', [LupaController::class, 'formEmail']);
Route::post('/lupa', [LupaController::class, 'kirimKode'])->middleware('throttle:3,10,lupa-kirim');
Route::get('/lupa/kode', [LupaController::class, 'formKode']);
Route::post('/lupa/kode', [LupaController::class, 'cekKode'])->middleware('throttle:10,10,lupa-kode');
Route::get('/lupa/totp', [LupaController::class, 'formTotp']);
Route::post('/lupa/totp', [LupaController::class, 'cekTotp'])->middleware('throttle:10,10,lupa-totp');
Route::get('/lupa/baru', [LupaController::class, 'formBaru']);
Route::post('/lupa/baru', [LupaController::class, 'simpan']);

// Tautan verifikasi email (bertanda tangan, tidak perlu login)
Route::get('/email/verifikasi/{id}/{hash}', function (Request $request, $id, $hash) {
    $user = User::findOrFail($id);
    abort_unless(hash_equals(sha1($user->getEmailForVerification()), (string) $hash), 403);
    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new Verified($user));
        LogAktivitas::catat('email_terverifikasi', null, $user->id);

        if ($user->role === 'penerima'
            && $user->status_penerima === 'menunggu'
            && $user->foto_verifikasi
            && $user->foto_ktp_verifikasi) {
            NotifikasiAdmin::kirim(
                'Penerima baru menunggu verifikasi',
                $user->name.' sudah memverifikasi email dan mengirim dua foto verifikasi.',
                '/admin/penerima'
            );
        }
    }

    return redirect('/masuk')->with('status', 'Email berhasil diverifikasi. Silakan masuk.');
})->middleware('signed')->name('verification.verify');

// ---------- Login sudah, email belum diverifikasi ----------
Route::middleware('auth')->group(function () {
    Route::get('/email/verifikasi', function (Request $request) {
        $user = $request->user();
        if ($user->role === 'penerima'
            && $user->status_penerima === 'menunggu'
            && (! $user->foto_verifikasi || ! $user->foto_ktp_verifikasi)) {
            return redirect()->route('penerima.verifikasi-foto');
        }

        return view('auth.verifikasi');
    })->name('verification.notice');
    Route::get('/verifikasi-penerima', [PenerimaVerifikasiController::class, 'form'])
        ->name('penerima.verifikasi-foto');
    Route::post('/verifikasi-penerima', [PenerimaVerifikasiController::class, 'simpan'])
        ->middleware('throttle:5,1,foto-verifikasi-penerima')
        ->name('penerima.verifikasi-foto.simpan');

    Route::post('/email/kirim-ulang', [AuthController::class, 'kirimUlangVerifikasi'])
        ->middleware('throttle:3,1,email-ulang')
        ->name('verification.send');
});

// ---------- Email terverifikasi, PIN belum dimasukkan ----------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/pin/buat', [PinController::class, 'formBuat']);
    Route::post('/pin/buat', [PinController::class, 'buat']);
    Route::get('/pin/masuk', [PinController::class, 'formMasuk']);
    Route::post('/pin/masuk', [PinController::class, 'masuk']);
});

// Password kedaluwarsa harus bisa diakses tanpa middleware password.baru.
Route::middleware(['auth', 'verified', 'pin'])->group(function () {
    Route::get('/password/kedaluwarsa', [KedaluwarsaController::class, 'form']);
    Route::post('/password/kedaluwarsa', [KedaluwarsaController::class, 'simpan'])->middleware('throttle:5,1,password-kedaluwarsa');
    Route::get('/totp/aktifkan', [TotpController::class, 'formAktifkan']);
    Route::post('/totp/aktifkan', [TotpController::class, 'aktifkan'])->middleware('throttle:10,1,totp-aktif');
    Route::get('/totp/kode-pulih', [TotpController::class, 'kodePulih']);
    Route::get('/totp/verifikasi', [TotpController::class, 'formVerifikasi']);
    Route::post('/totp/verifikasi', [TotpController::class, 'verifikasi'])->middleware('throttle:10,1,totp-verif');
});

// ---------- Pengguna penuh: login, email, dan PIN ----------
Route::middleware(['auth', 'verified', 'pin', 'password.baru', 'totp'])->group(function () {
    Route::get('/barang-saya/{barang}/label', [DonaturBarangController::class, 'label']);
    Route::get('/donasi/{donasi}/label', [DonaturBarangController::class, 'labelDonasi']);
    Route::get('/media/video/{media}', [MediaController::class, 'video']);
    Route::post('/pengaturan/sesi/{ref}/keluarkan', [PengaturanController::class, 'keluarkanSesi'])
    ->where('ref', '[a-f0-9]{64}')->middleware('throttle:10,1,keluarkan-sesi');

    // Notifikasi status
    Route::post('/laporan-masalah', [LaporanMasalahController::class, 'store'])->middleware('throttle:5,1,laporan-masalah');
    Route::get('/laporan-masalah/{laporan}/media/{jenis}', [LaporanMasalahController::class, 'media'])->whereIn('jenis', ['foto', 'video', 'bukti-petugas']);
    Route::get('/notifikasi', [StatusNotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/status', [StatusNotifikasiController::class, 'status'])
        ->middleware('throttle:60,1')->name('notifikasi.status');
    Route::post('/notifikasi/{id}/buka', [StatusNotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [StatusNotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

    // Donatur
    Route::get('/berbagi', [DonaturBarangController::class, 'create']);
    Route::post('/berbagi', [DonaturBarangController::class, 'store']);
    Route::get('/barang-saya', [DonaturBarangController::class, 'saya']);
    Route::post('/barang-saya/{barang}/tarik', [DonaturBarangController::class, 'tarik']);
    Route::post('/barang-saya/{barang}/kebutuhan-mendesak/tanggapi', [DonaturBarangController::class, 'tanggapiUsulanKebutuhanMendesak']);
    Route::post('/barang-saya/{barang}/kebutuhan-mendesak/{target}', [DonaturBarangController::class, 'ajukanKeKebutuhanMendesak']);
    Route::get('/barang-saya/{barang}/ubah', [DonaturBarangController::class, 'edit']);
    Route::post('/barang-saya/{barang}/ubah', [DonaturBarangController::class, 'update']);
    Route::get('/bukti/{tugas}/{jenis}', [PetugasController::class, 'bukti']);
    Route::get('/bukti-pengambilan/{pengambilan}', [PetugasController::class, 'buktiPengambilan']);

    // Penerima
    Route::get('/status-penerima', [PenerimaController::class, 'status']);
    Route::post('/barang/{barang}/ajukan', [PermintaanController::class, 'store']);
    Route::get('/permintaan-saya', [PermintaanController::class, 'saya']);
    Route::post('/permintaan-saya/{permintaan}/batal', [PermintaanController::class, 'batal']);
    Route::post('/status-penerima/ajukan-ulang', [PenerimaController::class, 'ajukanUlang'])->middleware('throttle:5,1,ajukan-ulang');

    // Pengaturan (semua peran)
    Route::get('/pengaturan', [PengaturanController::class, 'index']);
    Route::post('/pengaturan/profil', [PengaturanController::class, 'profil']);
    Route::post('/pengaturan/password', [PengaturanController::class, 'password'])->middleware('throttle:5,1,ganti-password');
    Route::post('/pengaturan/pin', [PengaturanController::class, 'pin'])->middleware('throttle:5,1,ganti-pin');
    Route::post('/pengaturan/foto', [PengaturanController::class, 'foto'])->middleware('throttle:10,1,foto');
    Route::post('/pengaturan/foto/hapus', [PengaturanController::class, 'hapusFoto']);
    Route::post('/pengaturan/keluar-semua', [PengaturanController::class, 'keluarSemua'])->middleware('throttle:5,1,keluar-semua');
    Route::post('/pengaturan/hapus-akun', [PengaturanController::class, 'hapusAkun'])->middleware('throttle:5,1,hapus-akun');

    Route::middleware(['auth', 'verified', 'pin', 'password.baru', 'petugas'])->prefix('petugas')->group(function () {
        Route::get('/', [PetugasController::class, 'dashboard']);

        // Pengambilan: donatur ke posko
        Route::get('/pengambilan', [PetugasController::class, 'pengambilan']);
        Route::post('/pengambilan/ambil', [PetugasController::class, 'ambilPengambilan'])->middleware('throttle:10,1,ambil-ambil');
        Route::post('/pengambilan/jadwalkan', [PetugasController::class, 'jadwalkanPengambilan'])->middleware('throttle:20,1,jadwalkan-ambil');
        Route::post('/pengambilan/selesai', [PetugasController::class, 'selesaiPengambilan'])->middleware('throttle:10,1,selesai-ambil');
        Route::post('/pengambilan/{pengambilan}/laporkan', [PetugasController::class, 'laporkanPengambilan'])->middleware('throttle:10,1,laporkan-ambil');
        Route::post('/pengambilan/{pengambilan}/lepas', [PetugasController::class, 'lepasPengambilan']);
        Route::post('/pengambilan/{pengambilan}/tanggapi-pengalihan', [PetugasController::class, 'tanggapiPengalihan']);

        // Pengiriman: posko ke penerima
        Route::get('/laporan', [PetugasLaporanController::class, 'index']);
        Route::post('/laporan/{laporan}/ubah', [PetugasLaporanController::class, 'ubah'])->middleware('throttle:20,1,laporan-petugas');
        Route::get('/pengiriman', [PetugasController::class, 'pengiriman']);
        Route::post('/pengiriman/{tugas}/ambil', [PetugasController::class, 'ambilPengiriman'])->middleware('throttle:10,1,ambil-kirim');
        Route::post('/pengiriman/{tugas}/perkiraan-tiba', [PetugasController::class, 'perbaruiPerkiraanTiba'])->middleware('throttle:20,1,perkiraan-tiba');
        Route::post('/pengiriman/{tugas}/lepas', [PetugasController::class, 'lepasPengiriman']);
        Route::post('/pengiriman/{tugas}/laporkan-gagal', [PetugasController::class, 'laporkanPengirimanGagal'])->middleware('throttle:10,1,laporan-kirim');
        Route::post('/pengiriman/{tugas}/selesai', [PetugasController::class, 'selesaiPengiriman'])->middleware('throttle:5,1,kode-serah');
        Route::post('/pengiriman/{tugas}/foto-serah-ulang', [PetugasController::class, 'kirimFotoSerahUlang'])->middleware('throttle:5,1,foto-serah');

        Route::get('/riwayat', [PetugasController::class, 'riwayat']);
    });
});

// ---------- Admin ----------
Route::middleware(['auth', 'verified', 'pin', 'password.baru', 'admin', 'totp'])->prefix('admin')->group(function () {
    Route::get('/', [AdminBarangController::class, 'dashboard']);

    Route::get('/nik-demo', [DemoNikController::class, 'index']);
    Route::get('/nik-demo/template', [DemoNikController::class, 'template']);
    Route::post('/nik-demo', [DemoNikController::class, 'store']);
    Route::post('/nik-demo/pratinjau', [DemoNikController::class, 'pratinjau']);
    Route::post('/nik-demo/impor', [DemoNikController::class, 'impor']);
    Route::post('/nik-demo/batal-pratinjau', [DemoNikController::class, 'batalPratinjau']);
    Route::put('/nik-demo/{demoNik}', [DemoNikController::class, 'update']);
    Route::delete('/nik-demo/{demoNik}', [DemoNikController::class, 'destroy']);

    Route::get('/pengguna', [AdminPenggunaController::class, 'index']);
    Route::post('/pengguna/petugas', [AdminPenggunaController::class, 'buatPetugas']);
    Route::post('/pengguna/{user}/nonaktifkan', [AdminPenggunaController::class, 'nonaktifkan']);
    Route::post('/pengguna/{user}/aktifkan', [AdminPenggunaController::class, 'aktifkan']);
    Route::delete('/pengguna/{user}', [AdminPenggunaController::class, 'hapus']);

    Route::get('/barang', [AdminBarangController::class, 'index']);
    Route::get('/barang/kelola', [AdminBarangController::class, 'kelola']);
    Route::get('/barang/arsip', [AdminBarangController::class, 'arsip']);
    Route::get('/barang/arsip/ekspor', [AdminBarangController::class, 'eksporArsip']);
    Route::post('/barang/{barang}/tarik', [AdminBarangController::class, 'tarik']);
    Route::post('/barang/{barang}/usulkan-kebutuhan-mendesak', [AdminBarangController::class, 'usulkanPemindahan']);
    Route::post('/barang/{barang}/tanggapi-kebutuhan-mendesak', [AdminBarangController::class, 'tanggapiPemindahan']);
    Route::delete('/barang/{barang}/foto/{foto}', [AdminBarangController::class, 'hapusFoto']);
    Route::post('/barang/{barang}/setujui', [AdminBarangController::class, 'setujui']);
    Route::post('/barang/{barang}/tolak', [AdminBarangController::class, 'tolak']);

    Route::get('/penerima', [AdminPenerimaController::class, 'index']);
    Route::get('/penerima/{user}/dokumen', [AdminPenerimaController::class, 'dokumen']);
    Route::get('/penerima/{user}/foto-verifikasi', [PenerimaVerifikasiController::class, 'fotoUntukAdmin']);
    Route::get('/penerima/{user}/foto-verifikasi/{jenis}', [PenerimaVerifikasiController::class, 'fotoUntukAdmin'])->whereIn('jenis', ['ktp', 'wajah']);
    Route::post('/penerima/{user}/setujui', [AdminPenerimaController::class, 'setujui']);
    Route::post('/penerima/{user}/tolak', [AdminPenerimaController::class, 'tolak']);

    Route::get('/permintaan', [AdminPermintaanController::class, 'index']);
    Route::post('/permintaan/{permintaan}/setujui', [AdminPermintaanController::class, 'setujui']);
    Route::post('/permintaan/{permintaan}/tolak', [AdminPermintaanController::class, 'tolak']);
    Route::post('/permintaan/{permintaan}/kembalikan-barang', [AdminPermintaanController::class, 'kembalikanBarangKeKatalog']);

    Route::get('/laporan', [AdminLaporanController::class, 'index']);
    Route::post('/laporan/{laporan}/ubah', [AdminLaporanController::class, 'ubah'])->middleware('throttle:20,1,laporan-ubah');

    Route::get('/pengiriman', [AdminPengirimanController::class, 'index']);
    Route::get('/pengiriman/ekspor', [AdminPengirimanController::class, 'ekspor']);
    Route::post('/pengiriman/{tugas}/jadwalkan-ulang', [AdminPengirimanController::class, 'jadwalkanUlangPengantaran']);
    Route::post('/pengiriman/{tugas}/tarik', [AdminPengirimanController::class, 'tarikPengantaranGagal']);
    Route::post('/pengiriman/{tugas}/foto-serah/minta-ulang', [AdminPengirimanController::class, 'mintaFotoSerahUlang']);
    Route::post('/pengiriman/{tugas}/foto-serah/setujui', [AdminPengirimanController::class, 'setujuiFotoSerah']);
    Route::post('/pengambilan/{pengambilan}/lanjutkan', [AdminPengirimanController::class, 'lanjutkanPengambilan']);
    Route::post('/pengambilan/{pengambilan}/terima-di-posko', [AdminPengirimanController::class, 'terimaBarangDiPosko']);
    Route::post('/pengambilan/{pengambilan}/hubungi-petugas', [AdminPengirimanController::class, 'hubungiPetugas']);
    Route::post('/pengambilan/{pengambilan}/ajukan-pengalihan', [AdminPengirimanController::class, 'ajukanPengalihan']);

    Route::get('/log', [AdminLogController::class, 'index']);

    Route::get('/kebutuhan', [AdminKebutuhanController::class, 'index']);

    Route::post('/kebutuhan', [AdminKebutuhanController::class, 'store']);
    Route::post('/kebutuhan/{kebutuhan}/ubah', [AdminKebutuhanController::class, 'update']);
    Route::post('/kebutuhan/{kebutuhan}/hapus', [AdminKebutuhanController::class, 'hapus']);

    Route::get('/berita', [AdminBeritaController::class, 'index']);
    Route::post('/berita', [AdminBeritaController::class, 'store']);
    Route::post('/berita/{berita}/ubah', [AdminBeritaController::class, 'update']);
    Route::post('/berita/{berita}/tampil', [AdminBeritaController::class, 'tampil']);
    Route::post('/berita/{berita}/hapus', [AdminBeritaController::class, 'hapus']);

    Route::get('/peringatan', [AdminPeringatanController::class, 'index']);
    Route::post('/peringatan/baca', [AdminPeringatanController::class, 'baca']);

    Route::get('/backup', [AdminBackupController::class, 'index']);
    Route::post('/backup/jalankan', [AdminBackupController::class, 'jalankan'])->middleware('throttle:5,1,backup-jalan');
    Route::get('/backup/status', [AdminBackupController::class, 'status'])->middleware('throttle:60,1');
    Route::post('/backup/unduh', [AdminBackupController::class, 'unduh'])->middleware('throttle:5,1,backup-unduh');
});
// ---------- Tunggu verifikasi admin ----------
Route::get('/tunggu-verifikasi', function () {
    $user = auth()->user();

    if ($user->role === 'penerima' && $user->status_penerima === 'menunggu') {
        return view('auth.tunggu-verifikasi');
    }

    if ($user->role === 'penerima' && $user->status_penerima === 'disetujui') {
        return redirect('/status-penerima')->with('status', 'Akun Anda diterima oleh admin. Sekarang Anda sudah bisa mengajukan permintaan barang.');
    }

    return redirect('/status-penerima');
})->middleware(['auth', 'verified', 'pin'])->name('tunggu-verifikasi');

// ---------- Tunggu verifikasi admin ----------
// test line

// test
