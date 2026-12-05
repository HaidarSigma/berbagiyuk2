<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginRateLimitAlertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'mail.default' => 'array',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('role')->default('donatur');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi', 60);
            $table->string('keterangan', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('peringatan_keamanan', function (Blueprint $table) {
            $table->id();
            $table->string('jenis');
            $table->text('pesan');
            $table->unsignedInteger('jumlah');
            $table->json('akun_terkait')->nullable();
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_rate_limited_login_creates_an_admin_alert_for_the_attempted_account(): void
    {
        DB::table('users')->insert([
            'name' => 'Akun yang Dicoba',
            'email' => 'akun@example.com',
            'password' => Hash::make('kata-sandi-benar'),
            'role' => 'donatur',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ip = '192.0.2.'.random_int(1, 254);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/masuk', ['email' => 'akun@example.com', 'password' => 'salah'])
                ->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/masuk', ['email' => 'akun@example.com', 'password' => 'salah'])
            ->assertTooManyRequests();

        $this->assertDatabaseHas('peringatan_keamanan', [
            'jenis' => 'login_dibatasi',
        ]);
        $peringatan = DB::table('peringatan_keamanan')->where('jenis', 'login_dibatasi')->first();
        $this->assertSame([[
            'name' => 'Akun yang Dicoba',
            'email' => 'akun@example.com',
        ]], json_decode($peringatan->akun_terkait, true));
    }
}
