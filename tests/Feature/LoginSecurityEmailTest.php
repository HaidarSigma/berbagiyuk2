<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\PeringatanKeamanan;
use App\Support\Pantau;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginSecurityEmailTest extends TestCase
{
    private string $cachePath;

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
            'mail.default' => 'array',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        $this->cachePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'berbagiyuk-login-security-'.bin2hex(random_bytes(6));
        config(['cache.stores.file.path' => $this->cachePath]);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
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

    protected function tearDown(): void
    {
        if (isset($this->cachePath) && is_dir($this->cachePath)) {
            File::deleteDirectory($this->cachePath);
        }

        parent::tearDown();
    }

    public function test_email_is_sent_once_after_eight_failed_attempts_for_a_verified_account(): void
    {
        DB::table('users')->insert([
            'name' => 'Donatur Contoh',
            'email' => 'donatur@example.com',
            'email_verified_at' => now(),
            'role' => 'donatur',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $latestId = $this->catatPercobaanGagal('donatur@example.com', '203.0.113.8', 8);

        Pantau::periksa(LogAktivitas::findOrFail($latestId));
        Pantau::periksa(LogAktivitas::findOrFail($latestId));
        app()->terminate();

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $messages = $transport->messages();

        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage()->toString();
        $this->assertStringContainsString('donatur@example.com', $email);
        $this->assertStringContainsString('203.0.113.8', $email);
        $this->assertStringContainsString('atur ulang kata sandi', $email);
        $this->assertStringContainsString('Peringatan keamanan akun BerbagiYuk', $email);

        $peringatan = PeringatanKeamanan::where('jenis', 'satu_ip')->firstOrFail();
        $this->assertSame([[
            'name' => 'Donatur Contoh',
            'email' => 'donatur@example.com',
        ]], $peringatan->akun_terkait);
    }

    public function test_no_email_is_sent_before_the_threshold_or_to_an_unverified_account(): void
    {
        DB::table('users')->insert([
            'name' => 'Pengguna Terverifikasi',
            'email' => 'verified@example.com',
            'email_verified_at' => now(),
            'role' => 'donatur',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $latestId = $this->catatPercobaanGagal('verified@example.com', '203.0.113.9', 7);
        Pantau::periksa(LogAktivitas::findOrFail($latestId));

        DB::table('users')->insert([
            'name' => 'Pengguna Belum Verifikasi',
            'email' => 'pending@example.com',
            'email_verified_at' => null,
            'role' => 'donatur',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $latestId = $this->catatPercobaanGagal('pending@example.com', '203.0.113.10', 8);
        Pantau::periksa(LogAktivitas::findOrFail($latestId));
        app()->terminate();

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_locked_pin_alert_includes_the_affected_account_name(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Akun Donatur',
            'email' => 'akun@example.com',
            'email_verified_at' => now(),
            'role' => 'donatur',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $latestId = 0;
        for ($i = 0; $i < 3; $i++) {
            $latestId = DB::table('log_aktivitas')->insertGetId([
                'user_id' => $userId,
                'aksi' => 'pin_terkunci',
                'keterangan' => 'Percobaan saat akun terkunci',
                'ip' => '203.0.113.11',
                'created_at' => now()->subMinutes(5)->addSeconds($i),
            ]);
        }

        Pantau::periksa(LogAktivitas::findOrFail($latestId));

        $peringatan = PeringatanKeamanan::where('jenis', 'banyak_terkunci')->firstOrFail();
        $this->assertSame([[
            'name' => 'Akun Donatur',
            'email' => 'akun@example.com',
        ]], $peringatan->akun_terkait);
    }

    private function catatPercobaanGagal(string $email, string $ip, int $jumlah): int
    {
        $latestId = 0;

        for ($i = 1; $i <= $jumlah; $i++) {
            $latestId = DB::table('log_aktivitas')->insertGetId([
                'aksi' => 'login_gagal',
                'keterangan' => 'Email: '.$email,
                'ip' => $ip,
                'created_at' => now()->subMinutes(9)->addSeconds($i),
            ]);
        }

        return $latestId;
    }
}
