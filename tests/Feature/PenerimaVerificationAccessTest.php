<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PenerimaVerificationAccessTest extends TestCase
{
    private function penerima(string $status, ?string $fotoVerifikasi = null): User
    {
        $user = new User;
        $user->forceFill([
            'id' => 1,
            'role' => 'penerima',
            'status_penerima' => $status,
            'foto_verifikasi' => $fotoVerifikasi,
            'aktif' => true,
            'email_verified_at' => now(),
            'pin' => 'hash',
            'sesi_versi' => 0,
            'password_changed_at' => now(),
        ]);

        return $user;
    }

    public function test_penerima_menunggu_admin_diarahkan_ke_halaman_tunggu(): void
    {
        $response = $this->actingAs($this->penerima('menunggu', 'foto-verifikasi-penerima/foto.jpg.enc'))
            ->withSession(['pin_ok' => true, 'sesi_versi' => 0])
            ->get('/pengaturan');

        $response->assertRedirect('/tunggu-verifikasi');
    }

    public function test_penerima_menunggu_tanpa_foto_diarahkan_ke_kamera_verifikasi(): void
    {
        $response = $this->actingAs($this->penerima('menunggu'))
            ->withSession(['pin_ok' => true, 'sesi_versi' => 0])
            ->get('/tunggu-verifikasi');

        $response->assertRedirect(route('penerima.verifikasi-foto'));
    }

    public function test_penerima_ditolak_diarahkan_ke_status_dan_tetap_bisa_mengajukan_ulang(): void
    {
        $response = $this->actingAs($this->penerima('ditolak'))
            ->withSession(['pin_ok' => true, 'sesi_versi' => 0])
            ->get('/permintaan-saya');

        $response->assertRedirect('/status-penerima');

        $status = $this->actingAs($this->penerima('ditolak'))
            ->withSession(['pin_ok' => true, 'sesi_versi' => 0])
            ->get('/status-penerima');

        $status->assertOk()->assertSee('Ditolak');
    }

    public function test_penerima_yang_disetujui_mendapat_pemberitahuan_dari_admin(): void
    {
        $response = $this->actingAs($this->penerima('disetujui'))
            ->withSession(['pin_ok' => true, 'sesi_versi' => 0])
            ->get('/tunggu-verifikasi');

        $response->assertRedirect('/status-penerima')
            ->assertSessionHas('status', 'Akun Anda diterima oleh admin. Sekarang Anda sudah bisa mengajukan permintaan barang.');
    }
}
