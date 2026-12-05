<?php

namespace Tests\Unit;

use App\Notifications\DataMenungguAdmin;
use PHPUnit\Framework\TestCase;

class DataMenungguAdminTest extends TestCase
{
    public function test_menyediakan_payload_database_yang_dibaca_oleh_ui_notifikasi(): void
    {
        $notification = new DataMenungguAdmin(
            'Donasi baru',
            'Ada barang baru.',
            '/admin/barang'
        );

        $this->assertSame(['database'], $notification->via(new \stdClass));
        $this->assertSame([
            'judul' => 'Donasi baru',
            'pesan' => 'Ada barang baru.',
            'url' => '/admin/barang',
        ], $notification->toDatabase(new \stdClass));
    }
}
