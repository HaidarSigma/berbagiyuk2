<?php

namespace Tests\Unit;

use App\Models\LaporanMasalah;
use Tests\TestCase;

class LaporanMasalahTicketTest extends TestCase
{
    public function test_ticket_code_is_derived_from_creation_date_and_unique_id(): void
    {
        $laporan = new LaporanMasalah;
        $laporan->setRawAttributes([
            'id' => 123,
            'created_at' => '2026-11-28 08:00:00',
        ]);

        $this->assertSame('LAP-20261128-000123', $laporan->kode_tiket);
    }

    public function test_missing_creation_date_does_not_make_ticket_code_change_over_time(): void
    {
        $laporan = new LaporanMasalah;
        $laporan->setRawAttributes(['id' => 7]);

        $this->assertSame('LAP-00000000-000007', $laporan->kode_tiket);
    }
}
