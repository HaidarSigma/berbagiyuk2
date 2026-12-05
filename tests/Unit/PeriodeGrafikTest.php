<?php

namespace Tests\Unit;

use App\Support\PeriodeGrafik;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PeriodeGrafikTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_daily_periods_create_the_expected_number_of_buckets(): void
    {
        $sevenDays = PeriodeGrafik::konfigurasi('7_hari');
        $thirtyDays = PeriodeGrafik::konfigurasi('30_hari');
        $thisMonth = PeriodeGrafik::konfigurasi('bulan_ini');

        $this->assertCount(7, $sevenDays['bucket']);
        $this->assertCount(30, $thirtyDays['bucket']);
        $this->assertCount(17, $thisMonth['bucket']);
        $this->assertSame('2026-11-18', $thirtyDays['bucket']->first()['key']);
        $this->assertSame('2026-12-17', $thirtyDays['bucket']->last()['key']);
    }

    public function test_twelve_month_period_has_twelve_monthly_buckets(): void
    {
        $period = PeriodeGrafik::konfigurasi('12_bulan');

        $this->assertSame('bulan', $period['unit']);
        $this->assertCount(12, $period['bucket']);
        $this->assertSame('2026-01', $period['bucket']->first()['key']);
        $this->assertSame('2026-12', $period['bucket']->last()['key']);
    }

    public function test_monthly_bucket_sums_daily_counts_for_that_month(): void
    {
        $period = PeriodeGrafik::konfigurasi('12_bulan');
        $dailyCounts = collect([
            '2026-12-01' => 2,
            '2026-12-10' => 3,
            '2026-11-30' => 4,
        ]);

        $this->assertSame(5, PeriodeGrafik::jumlahPerBucket(
            $dailyCounts,
            $period['bucket']->last(),
            $period['unit']
        ));
    }

    public function test_unknown_period_is_rejected(): void
    {
        try {
            PeriodeGrafik::konfigurasi('periode-lain');
            $this->fail('Invalid chart periods should be rejected.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
    }
}
