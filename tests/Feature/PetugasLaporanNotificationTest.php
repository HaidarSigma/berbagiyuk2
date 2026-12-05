<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsurePasswordFresh;
use App\Http\Middleware\EnsurePin;
use App\Http\Middleware\EnsureTotp;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LaporanMasalah;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetugasLaporanNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->string('role')->default('donatur');
            $table->boolean('aktif')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('kategoris', function ($table) {
            $table->increments('id');
            $table->string('nama');
            $table->timestamps();
        });
        Schema::create('barangs', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('kategori_id');
            $table->string('judul');
            $table->string('token')->nullable();
            $table->timestamps();
        });
        Schema::create('permintaans', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('barang_id');
            $table->unsignedInteger('penerima_id');
            $table->string('status')->default('menunggu');
            $table->timestamps();
        });
        Schema::create('laporan_masalah', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('permintaan_id');
            $table->unsignedInteger('pelapor_id');
            $table->unsignedInteger('ditugaskan_ke')->nullable();
            $table->unsignedInteger('ditangani_oleh')->nullable();
            $table->string('kategori');
            $table->text('pesan');
            $table->string('status');
            $table->text('tanggapan')->nullable();
            $table->string('foto_tindak_lanjut_path')->nullable();
            $table->timestamp('ditangani_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function ($table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('log_aktivitas', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('aksi');
            $table->string('keterangan')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_completing_a_report_updates_its_status_and_notifies_the_reporter(): void
    {
        Storage::fake('local');
        [$petugas, $pelapor, $laporan] = $this->buatLaporanDitugaskan();

        $this->actingAs($petugas)
            ->withoutMiddleware([
                EnsurePin::class,
                EnsurePasswordFresh::class,
                EnsureTotp::class,
            ])
            ->post('/petugas/laporan/'.$laporan->id.'/ubah', [
                'status' => 'selesai',
                'tanggapan' => 'Masalah sudah diperbaiki.',
                'foto_tindak_lanjut' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('laporan_masalah', [
            'id' => $laporan->id,
            'status' => 'selesai',
            'tanggapan' => 'Masalah sudah diperbaiki.',
        ]);

        $notifikasi = $pelapor->notifications()->first();
        $this->assertNotNull($notifikasi);
        $this->assertSame('Laporan masalah selesai ditangani', $notifikasi->data['judul']);
        $this->assertStringContainsString('Masalah sudah diperbaiki.', $notifikasi->data['pesan']);
    }

    public function test_petugas_must_choose_a_report_status(): void
    {
        [$petugas, , $laporan] = $this->buatLaporanDitugaskan();

        $this->actingAs($petugas)
            ->withoutMiddleware([
                EnsurePin::class,
                EnsurePasswordFresh::class,
                EnsureTotp::class,
            ])
            ->post('/petugas/laporan/'.$laporan->id.'/ubah', [
                'tanggapan' => 'Masalah sedang diperiksa.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('laporan_masalah', [
            'id' => $laporan->id,
            'status' => 'ditangani',
        ]);
    }

    private function buatLaporanDitugaskan(): array
    {
        $petugas = User::factory()->create(['role' => 'petugas', 'password' => Hash::make('password')]);
        $pelapor = User::factory()->create(['role' => 'donatur', 'password' => Hash::make('password')]);
        $penerima = User::factory()->create(['role' => 'penerima', 'password' => Hash::make('password')]);
        $kategori = Kategori::create(['nama' => 'Peralatan']);
        $barang = Barang::create([
            'user_id' => $pelapor->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Barang donasi',
        ]);
        $permintaan = Permintaan::create([
            'barang_id' => $barang->id,
            'penerima_id' => $penerima->id,
            'status' => 'disetujui',
        ]);
        $laporan = LaporanMasalah::create([
            'permintaan_id' => $permintaan->id,
            'pelapor_id' => $pelapor->id,
            'ditugaskan_ke' => $petugas->id,
            'kategori' => 'lainnya',
            'pesan' => 'Ada masalah pada pengiriman barang.',
            'status' => 'ditangani',
        ]);

        return [$petugas, $pelapor, $laporan];
    }
}
