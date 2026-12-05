<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PeringatanKeamananAccountsMigrationTest extends TestCase
{
    public function test_existing_ip_alerts_are_backfilled_with_affected_account_names(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email');
        });
        Schema::create('log_aktivitas', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi');
            $table->string('keterangan')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('peringatan_keamanan', function ($table) {
            $table->id();
            $table->string('jenis');
            $table->string('pesan');
            $table->unsignedInteger('jumlah');
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert([
            'name' => 'Donatur Contoh',
            'email' => 'donatur@example.com',
        ]);
        DB::table('peringatan_keamanan')->insert([
            'jenis' => 'satu_ip',
            'pesan' => '8 percobaan gagal dari satu alamat IP (203.0.113.11) dalam 10 menit.',
            'jumlah' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('log_aktivitas')->insert([
            'aksi' => 'login_gagal',
            'keterangan' => 'Email: donatur@example.com',
            'ip' => '203.0.113.11',
            'created_at' => now()->subMinutes(5),
        ]);

        $migration = require database_path('migrations/2026_12_02_000002_tambah_akun_terkait_ke_peringatan_keamanan.php');
        $migration->up();

        $this->assertSame([[
            'name' => 'Donatur Contoh',
            'email' => 'donatur@example.com',
        ]], json_decode(DB::table('peringatan_keamanan')->value('akun_terkait'), true));
    }
}
