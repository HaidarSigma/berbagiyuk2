<?php

namespace Tests\Unit;

use App\Notifications\TugasBaruPetugas;
use PHPUnit\Framework\TestCase;

class TugasBaruPetugasTest extends TestCase
{
    public function test_menyediakan_payload_database_untuk_kartu_notifikasi_petugas(): void
    {
        $notification = new TugasBaruPetugas(
            'Pengambilan baru tersedia',
            'Barang siap dijemput.',
            '/petugas/pengambilan'
        );

        $this->assertSame(['database'], $notification->via(new \stdClass));
        $this->assertSame([
            'judul' => 'Pengambilan baru tersedia',
            'pesan' => 'Barang siap dijemput.',
            'url' => '/petugas/pengambilan',
        ], $notification->toDatabase(new \stdClass));
    }
}
