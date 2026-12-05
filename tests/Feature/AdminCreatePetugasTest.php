<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCreatePetugasTest extends TestCase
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
            $table->text('no_hp')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('role')->default('donatur');
            $table->boolean('terverifikasi')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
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

    public function test_new_petugas_password_is_fresh_for_three_months(): void
    {
        $this->actingAs(new User(['role' => 'admin']))
            ->withoutMiddleware()
            ->post('/admin/pengguna/petugas?tab=petugas', [
                'name' => 'Petugas Baru',
                'email' => 'petugas@example.test',
                'no_hp' => '081234567890',
                'password' => 'PetugasAwal1!',
            ])
            ->assertSessionHas('status');

        $petugas = User::where('email', 'petugas@example.test')->firstOrFail();

        $this->assertSame('petugas', $petugas->role);
        $this->assertFalse($petugas->passwordKedaluwarsa());
        $this->assertTrue($petugas->wajib_ganti_password);
        $this->assertNull($petugas->foto_profil);
    }

    public function test_admin_can_create_petugas_with_a_profile_photo(): void
    {
        Storage::fake('public');

        $this->actingAs(new User(['role' => 'admin']))
            ->withoutMiddleware()
            ->post('/admin/pengguna/petugas?tab=petugas', [
                'name' => 'Petugas Berfoto',
                'email' => 'petugas.foto@example.test',
                'no_hp' => '081234567890',
                'password' => 'PetugasAwal1!',
                'foto_profil' => UploadedFile::fake()->image('profil.jpg'),
            ])
            ->assertSessionHas('status');

        $petugas = User::where('email', 'petugas.foto@example.test')->firstOrFail();

        $this->assertNotNull($petugas->foto_profil);
        Storage::disk('public')->assertExists($petugas->foto_profil);
    }
}
