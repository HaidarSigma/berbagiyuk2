<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\DemoNik;
use App\Http\Controllers\AdminPenerimaController;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class PenerimaRegistrationLocationTest extends TestCase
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

        Schema::create('demo_niks', function ($table) {
            $table->id();
            $table->char('nik', 16)->unique();
            $table->string('nama', 100);
            $table->date('tanggal_lahir')->nullable();
            $table->string('alamat', 255);
            $table->string('kecamatan', 100);
            $table->string('desa_kelurahan', 100);
            $table->timestamps();
        });
        DemoNik::create([
            'nik' => '1234561205903456',
            'nama' => 'Pengurus Panti',
            'tanggal_lahir' => '1990-05-12',
            'alamat' => 'Jalan Merdeka RT 01/RW 02',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
        ]);
        session(['nik_demo_terverifikasi' => '1234561205903456']);

        Schema::create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->text('no_hp')->nullable();
            $table->string('role')->default('penerima');
            $table->boolean('aktif')->default(true);
            $table->boolean('terverifikasi')->default(false);
            $table->text('alamat')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('desa_kelurahan')->nullable();
            $table->text('latitude')->nullable();
            $table->text('longitude')->nullable();
            $table->string('jenis_penerima')->nullable();
            $table->string('nama_lembaga')->nullable();
            $table->string('dokumen')->nullable();
            $table->string('status_penerima')->nullable();
            $table->string('alasan_tolak_penerima')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('foto_verifikasi')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->timestamps();
        });
        Schema::create('log_aktivitas', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi');
            $table->text('keterangan')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_registration_saves_selected_orphanage_and_village(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran([
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
            'lembaga_panti' => 'nur-hidayah',
        ]))->assertRedirect(route('penerima.verifikasi-foto'));

        $penerima = User::where('email', 'panti@example.test')->firstOrFail();
        $this->assertSame('Panti Asuhan Nur Hidayah', $penerima->nama_lembaga);
        $this->assertSame('Teras', $penerima->kecamatan);
        $this->assertSame('Kopen', $penerima->desa_kelurahan);
        $this->assertStringContainsString('Desa/Kelurahan Kopen, Kecamatan Teras', $penerima->alamat);
    }

    public function test_registration_accepts_a_panti_not_in_the_shortlist(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran([
            'lembaga_panti' => 'lainnya',
            'nama_lembaga_lain' => 'Panti Harapan Baru',
        ]))->assertRedirect(route('penerima.verifikasi-foto'));

        $this->assertSame(
            'Panti Harapan Baru',
            User::where('email', 'panti@example.test')->firstOrFail()->nama_lembaga
        );
    }

    public function test_registration_does_not_require_a_profile_photo(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran())
            ->assertRedirect(route('penerima.verifikasi-foto'));

        $penerima = User::where('email', 'panti@example.test')->firstOrFail();
        $this->assertNull($penerima->foto_profil);
        $this->assertNull($penerima->foto_verifikasi);
    }

    public function test_registration_saves_date_of_birth_matching_nik(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran())
            ->assertRedirect(route('penerima.verifikasi-foto'));

        $this->assertSame(
            '1990-05-12',
            User::where('email', 'panti@example.test')->firstOrFail()->tanggal_lahir->format('Y-m-d')
        );
    }

    public function test_registration_rejects_date_of_birth_that_does_not_match_nik(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran([
            'tanggal_lahir' => '1990-05-13',
        ]))->assertSessionHasErrors('tanggal_lahir');

        $this->assertDatabaseMissing('users', ['email' => 'panti@example.test']);
    }

    public function test_registration_accepts_female_nik_day_offset(): void
    {
        $this->siapkanPenyimpananDanEmail();
        $nikPerempuan = '1234565205903456';
        DemoNik::create([
            'nik' => $nikPerempuan,
            'nama' => 'Pendaftar',
            'alamat' => 'Alamat',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
        ]);
        session(['nik_demo_terverifikasi' => $nikPerempuan]);

        $this->post('/daftar', $this->dataPendaftaran([
            'nik' => $nikPerempuan,
        ]))->assertRedirect(route('penerima.verifikasi-foto'));

        $this->assertSame(
            '1990-05-12',
            User::where('email', 'panti@example.test')->firstOrFail()->tanggal_lahir->format('Y-m-d')
        );
    }

    public function test_registration_is_rejected_when_nik_has_not_been_verified(): void
    {
        $this->siapkanPenyimpananDanEmail();
        session()->forget('nik_demo_terverifikasi');

        $this->post('/daftar', $this->dataPendaftaran())
            ->assertSessionHasErrors('nik');

        $this->assertFalse(User::where('email', 'panti@example.test')->exists());
    }

    public function test_registration_is_rejected_when_submitted_nik_differs_from_verified_nik(): void
    {
        $this->siapkanPenyimpananDanEmail();

        DemoNik::create([
            'nik' => '1234567890123455',
            'nama' => 'Nama Lain',
            'alamat' => 'Alamat Lain',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
        ]);

        $this->post('/daftar', $this->dataPendaftaran([
            'nik' => '1234567890123455',
        ]))->assertSessionHasErrors('nik');

        $this->assertFalse(User::where('email', 'panti@example.test')->exists());
    }

    public function test_camera_photo_is_encrypted_and_saved_to_private_storage(): void
    {
        $this->siapkanPenyimpananDanEmail();
        $this->post('/daftar', $this->dataPendaftaran())
            ->assertRedirect(route('penerima.verifikasi-foto'));

        $this->post(route('penerima.verifikasi-foto.simpan'), [
            'foto_verifikasi' => UploadedFile::fake()->image('wajah-dan-kartu.jpg'),
        ])->assertRedirect(route('verification.notice'));

        $penerima = User::where('email', 'panti@example.test')->firstOrFail();
        $this->assertNotNull($penerima->foto_verifikasi);
        $tersimpan = Storage::disk('local')->get($penerima->foto_verifikasi);
        $this->assertStringStartsWith("\xFF\xD8", Crypt::decrypt($tersimpan));
        $this->assertFalse(Storage::disk('public')->exists($penerima->foto_verifikasi));
    }

    public function test_camera_photo_accepts_png_fallback_from_browser(): void
    {
        $this->siapkanPenyimpananDanEmail();
        $this->post('/daftar', $this->dataPendaftaran())
            ->assertRedirect(route('penerima.verifikasi-foto'));

        $this->post(route('penerima.verifikasi-foto.simpan'), [
            'foto_verifikasi' => UploadedFile::fake()->image('foto-verifikasi.png'),
        ])->assertRedirect(route('verification.notice'));

        $penerima = User::where('email', 'panti@example.test')->firstOrFail();
        $this->assertStringEndsWith('.png.enc', $penerima->foto_verifikasi);
    }

    public function test_admin_decision_deletes_verification_photo(): void
    {
        $this->siapkanPenyimpananDanEmail();
        $path = 'foto-verifikasi-penerima/foto.jpg.enc';
        Storage::disk('local')->put($path, Crypt::encrypt('encrypted photo'));

        $penerima = User::create([
            'name' => 'Penerima Uji',
            'email' => 'penerima@example.test',
            'password' => 'password',
            'role' => 'penerima',
            'status_penerima' => 'menunggu',
        ]);
        $penerima->forceFill([
            'foto_verifikasi' => $path,
            'email_verified_at' => now(),
        ])->save();

        app(AdminPenerimaController::class)->setujui($penerima);

        $this->assertSame('disetujui', $penerima->fresh()->status_penerima);
        $this->assertNull($penerima->fresh()->foto_verifikasi);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    public function test_admin_queue_hides_recipients_until_email_is_verified(): void
    {
        $belumVerifikasi = User::create([
            'name' => 'Belum Verifikasi',
            'email' => 'belum@example.test',
            'password' => 'password',
            'role' => 'penerima',
            'status_penerima' => 'menunggu',
        ]);
        $sudahVerifikasi = User::create([
            'name' => 'Sudah Verifikasi',
            'email' => 'sudah@example.test',
            'password' => 'password',
            'role' => 'penerima',
            'status_penerima' => 'menunggu',
        ]);
        $sudahVerifikasi->forceFill(['email_verified_at' => now()])->save();

        $view = app(AdminPenerimaController::class)->index();

        $this->assertSame([$sudahVerifikasi->id], $view->getData()['penerima']->modelKeys());
        $this->assertNotContains($belumVerifikasi->id, $view->getData()['penerima']->modelKeys());
    }

    public function test_registration_requires_a_panti_choice_for_panti_recipients(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran([
            'lembaga_panti' => null,
        ]))->assertSessionHasErrors('lembaga_panti');

        $this->assertDatabaseMissing('users', ['email' => 'panti@example.test']);
    }

    public function test_registration_rejects_a_village_from_another_district(): void
    {
        $this->siapkanPenyimpananDanEmail();

        $this->post('/daftar', $this->dataPendaftaran([
            'kecamatan' => 'Selo',
            'desa_kelurahan' => 'Banyudono',
        ]))->assertSessionHasErrors('desa_kelurahan');

        $this->assertDatabaseMissing('users', ['email' => 'panti@example.test']);
    }

    public function test_every_boyolali_district_has_village_options(): void
    {
        $daftarDesa = config('wilayah.desa_kelurahan');

        $this->assertEqualsCanonicalizing(config('wilayah.kecamatan'), array_keys($daftarDesa));
        foreach ($daftarDesa as $pilihanDesa) {
            $this->assertNotEmpty($pilihanDesa);
        }
    }

    private function siapkanPenyimpananDanEmail(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();
    }

    private function dataPendaftaran(array $tambahan = []): array
    {
        return array_merge([
            'nik' => '1234561205903456',
            'tanggal_lahir' => '1990-05-12',
            'role' => 'penerima',
            'name' => 'Pengurus Panti',
            'email' => 'panti@example.test',
            'password' => 'AmanBerbagi!2026',
            'password_confirmation' => 'AmanBerbagi!2026',
            'no_hp' => '081234567890',
            'alamat' => 'Jalan Merdeka RT 01/RW 02',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
            'latitude' => '-7.5329',
            'longitude' => '110.5969',
            'jenis_penerima' => 'panti_yayasan',
            'lembaga_panti' => 'rpa-anugerah',
            'dokumen' => UploadedFile::fake()->create('izin.pdf', 20, 'application/pdf'),
        ], $tambahan);
    }
}
