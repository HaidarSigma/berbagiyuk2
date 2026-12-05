<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPasswordRecoveryTest extends TestCase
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
            $table->string('pin')->nullable();
            $table->unsignedTinyInteger('pin_percobaan')->default(0);
            $table->timestamp('pin_terkunci_sampai')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
            $table->string('role')->default('donatur');
            $table->text('totp_rahasia')->nullable();
            $table->boolean('totp_aktif')->default(false);
            $table->unsignedBigInteger('totp_terakhir')->default(0);
            $table->text('totp_kode_pulih')->nullable();
            $table->unsignedTinyInteger('totp_gagal')->default(0);
            $table->timestamp('totp_kunci_sampai')->nullable();
            $table->unsignedInteger('sesi_versi')->default(0);
            $table->timestamps();
        });
        Schema::create('reset_kode', function ($table) {
            $table->id();
            $table->string('email')->index();
            $table->enum('tujuan', ['password', 'pin']);
            $table->string('kode');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('dipakai_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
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

    public function test_admin_must_verify_email_and_totp_before_resetting_password(): void
    {
        $rahasia = Totp::buatRahasia();
        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin Demo',
            'email' => '19251167@bsi.ac.id',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'admin',
            'totp_rahasia' => $rahasia,
            'totp_aktif' => true,
            'email_verified_at' => null,
        ])->save();

        $kodeEmail = null;
        Mail::shouldReceive('raw')->twice()->andReturnUsing(function ($isi, $callback) use (&$kodeEmail) {
            if (preg_match('/akun BerbagiYuk kamu: (\d{6})/', $isi, $cocok)) {
                $kodeEmail = $cocok[1];
            }
        });

        $this->post('/lupa', ['email' => $admin->email, 'tujuan' => 'password'])
            ->assertRedirect('/lupa/kode');

        $this->assertNotNull($kodeEmail);
        $this->post('/lupa/kode', ['kode' => $kodeEmail])
            ->assertRedirect('/lupa/totp');

        $this->get('/lupa/baru')->assertForbidden();

        $kodeTotp = Totp::kode($rahasia, intdiv(time(), 30));
        $this->post('/lupa/totp', ['kode' => $kodeTotp])
            ->assertRedirect('/lupa/baru');

        $this->post('/lupa/baru', [
            'password' => 'PasswordBaru1!',
            'password_confirmation' => 'PasswordBaru1!',
        ])->assertRedirect('/masuk');

        $admin->refresh();
        $this->assertTrue(Hash::check('PasswordBaru1!', $admin->password));
        $this->assertTrue($admin->totp_aktif);
        $this->assertFalse($admin->wajib_ganti_password);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertSame(1, (int) $admin->sesi_versi);
        $this->assertDatabaseHas('reset_kode', [
            'email' => $admin->email,
            'tujuan' => 'password',
        ]);
    }

    public function test_petugas_must_have_totp_enabled_before_password_recovery(): void
    {
        $petugas = new User;
        $petugas->forceFill([
            'name' => 'Petugas Demo',
            'email' => 'petugas@example.test',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'petugas',
        ])->save();

        Mail::shouldReceive('raw')->never();

        $this->from('/lupa')
            ->post('/lupa', ['email' => $petugas->email, 'tujuan' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_petugas_can_reset_password_after_email_and_totp_verification(): void
    {
        $rahasia = Totp::buatRahasia();
        $petugas = new User;
        $petugas->forceFill([
            'name' => 'Petugas Demo',
            'email' => 'petugas@example.test',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'petugas',
            'totp_rahasia' => $rahasia,
            'totp_aktif' => true,
            'wajib_ganti_password' => true,
            'email_verified_at' => null,
        ])->save();

        $kodeEmail = null;
        Mail::shouldReceive('raw')->twice()->andReturnUsing(function ($isi, $callback) use (&$kodeEmail) {
            if (preg_match('/akun BerbagiYuk kamu: (\d{6})/', $isi, $cocok)) {
                $kodeEmail = $cocok[1];
            }
        });

        $this->post('/lupa', ['email' => $petugas->email, 'tujuan' => 'password'])
            ->assertRedirect('/lupa/kode');
        $this->assertNotNull($kodeEmail);
        $this->post('/lupa/kode', ['kode' => $kodeEmail])->assertRedirect('/lupa/totp');
        $this->post('/lupa/totp', ['kode' => Totp::kode($rahasia, intdiv(time(), 30))])
            ->assertRedirect('/lupa/baru');
        $this->post('/lupa/baru', [
            'password' => 'PasswordBaru1!',
            'password_confirmation' => 'PasswordBaru1!',
        ])->assertRedirect('/masuk');

        $petugas->refresh();
        $this->assertTrue(Hash::check('PasswordBaru1!', $petugas->password));
        $this->assertTrue($petugas->totp_aktif);
        $this->assertFalse($petugas->wajib_ganti_password);
        $this->assertNotNull($petugas->email_verified_at);
    }

    public function test_admin_can_reset_pin_after_email_and_totp_verification(): void
    {
        $this->assertStaffCanResetPin('admin', 'admin.pin@example.test');
    }

    public function test_petugas_can_reset_pin_after_email_and_totp_verification(): void
    {
        $this->assertStaffCanResetPin('petugas', 'petugas.pin@example.test');
    }

    public function test_demo_admin_email_migration_requires_new_email_to_be_verified(): void
    {
        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin Demo',
            'email' => 'admin@berbagiyuk.test',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        $migration = require base_path('database/migrations/2026_12_05_105800_update_demo_admin_email.php');
        $migration->up();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => '19251167@bsi.ac.id',
            'email_verified_at' => null,
            'sesi_versi' => 1,
        ]);
    }

    public function test_existing_staff_are_required_to_change_their_initial_password(): void
    {
        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin Demo',
            'email' => 'admin@example.test',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'admin',
        ])->save();
        $petugas = new User;
        $petugas->forceFill([
            'name' => 'Petugas Demo',
            'email' => 'petugas@example.test',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'petugas',
        ])->save();

        Schema::table('users', function ($table) {
            $table->dropColumn('wajib_ganti_password');
        });

        $migration = require base_path('database/migrations/2026_12_05_111500_add_password_change_requirement_to_users.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'wajib_ganti_password'));
        $this->assertTrue($admin->fresh()->wajib_ganti_password);
        $this->assertTrue($petugas->fresh()->wajib_ganti_password);
    }

    private function assertStaffCanResetPin(string $role, string $email): void
    {
        $rahasia = Totp::buatRahasia();
        $user = new User;
        $user->forceFill([
            'name' => ucfirst($role).' Demo',
            'email' => $email,
            'password' => Hash::make('PasswordLama1!'),
            'pin' => Hash::make('123456'),
            'role' => $role,
            'totp_rahasia' => $rahasia,
            'totp_aktif' => true,
        ])->save();

        $kodeEmail = null;
        Mail::shouldReceive('raw')->twice()->andReturnUsing(function ($isi, $callback) use (&$kodeEmail) {
            if (preg_match('/akun BerbagiYuk kamu: (\d{6})/', $isi, $cocok)) {
                $kodeEmail = $cocok[1];
            }
        });

        $this->post('/lupa', ['email' => $user->email, 'tujuan' => 'pin'])
            ->assertRedirect('/lupa/kode');
        $this->assertNotNull($kodeEmail);
        $this->post('/lupa/kode', ['kode' => $kodeEmail])->assertRedirect('/lupa/totp');
        $this->post('/lupa/totp', ['kode' => Totp::kode($rahasia, intdiv(time(), 30))])
            ->assertRedirect('/lupa/baru');
        $this->get('/lupa/baru')->assertOk()->assertSee('PIN baru (6 angka)');
        $this->post('/lupa/baru', [
            'pin' => '654321',
            'pin_confirmation' => '654321',
        ])->assertRedirect('/masuk');

        $user->refresh();
        $this->assertTrue(Hash::check('654321', $user->pin));
        $this->assertTrue($user->totp_aktif);
        $this->assertSame(1, (int) $user->sesi_versi);
    }
}
