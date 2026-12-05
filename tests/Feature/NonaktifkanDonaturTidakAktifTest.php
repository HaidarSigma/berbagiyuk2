<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NonaktifkanDonaturTidakAktifTest extends TestCase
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
            $table->string('role');
            $table->boolean('aktif')->default(true);
            $table->string('alasan_nonaktif')->nullable();
            $table->timestamps();
        });
        Schema::create('barangs', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('verifikasi');
            $table->string('status');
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

    public function test_only_donors_inactive_for_a_year_without_active_donations_are_deactivated(): void
    {
        $donaturSepi = $this->buatPengguna('donatur', 400);
        $donaturBaru = $this->buatPengguna('donatur', 200);
        $donaturTerbaru = $this->buatPengguna('donatur', 400);
        $donaturBerjalan = $this->buatPengguna('donatur', 400);
        $donaturMenungguVerifikasi = $this->buatPengguna('donatur', 400);
        $donaturDitolak = $this->buatPengguna('donatur', 400);
        $donaturDitarik = $this->buatPengguna('donatur', 400);
        $donaturSelesai = $this->buatPengguna('donatur', 400);
        $penerima = $this->buatPengguna('penerima', 400);
        $nonaktifManual = $this->buatPengguna('donatur', 400, false, 'Dinonaktifkan admin.');

        $this->buatBarang($donaturTerbaru, 30, 'disetujui', 'selesai');
        $this->buatBarang($donaturBerjalan, 500, 'disetujui', 'diproses');
        $this->buatBarang($donaturMenungguVerifikasi, 500, 'menunggu', 'menunggu_ambil');
        $this->buatBarang($donaturDitolak, 500, 'ditolak', 'menunggu_ambil');
        $this->buatBarang($donaturDitarik, 500, 'menunggu', 'ditarik');
        $this->buatBarang($donaturSelesai, 500, 'disetujui', 'selesai');

        Artisan::call('akun:nonaktifkan-donatur-tidak-aktif');

        $this->assertDatabaseHas('users', ['id' => $donaturSepi, 'aktif' => 0]);
        $this->assertDatabaseHas('users', ['id' => $donaturDitolak, 'aktif' => 0]);
        $this->assertDatabaseHas('users', ['id' => $donaturDitarik, 'aktif' => 0]);
        $this->assertDatabaseHas('users', ['id' => $donaturSelesai, 'aktif' => 0]);
        $this->assertDatabaseHas('users', ['id' => $donaturSepi, 'alasan_nonaktif' => 'Dinonaktifkan otomatis karena tidak ada barang donasi yang dikirim selama satu tahun.']);

        foreach ([$donaturBaru, $donaturTerbaru, $donaturBerjalan, $donaturMenungguVerifikasi, $penerima, $nonaktifManual] as $id) {
            $this->assertDatabaseHas('users', ['id' => $id, 'aktif' => (int) ($id === $nonaktifManual ? false : true)]);
        }

        $emailDonaturSepi = DB::table('users')->where('id', $donaturSepi)->value('email');
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'akun_dinonaktifkan_otomatis',
            'keterangan' => $emailDonaturSepi.' | Dinonaktifkan otomatis karena tidak ada barang donasi yang dikirim selama satu tahun.',
        ]);
    }

    private function buatPengguna(string $role, int $umurHari, bool $aktif = true, ?string $alasan = null): int
    {
        return DB::table('users')->insertGetId([
            'name' => ucfirst($role),
            'email' => $role.'-'.$umurHari.'-'.uniqid().'@example.test',
            'role' => $role,
            'aktif' => $aktif,
            'alasan_nonaktif' => $alasan,
            'created_at' => now()->subDays($umurHari),
            'updated_at' => now()->subDays($umurHari),
        ]);
    }

    private function buatBarang(int $userId, int $umurHari, string $verifikasi, string $status): void
    {
        DB::table('barangs')->insert([
            'user_id' => $userId,
            'verifikasi' => $verifikasi,
            'status' => $status,
            'created_at' => now()->subDays($umurHari),
            'updated_at' => now()->subDays($umurHari),
        ]);
    }
}
