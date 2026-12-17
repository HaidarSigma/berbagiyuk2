<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('akun:nonaktifkan-donatur-tidak-aktif')
            ->dailyAt('03:00')
            ->withoutOverlapping();
        $schedule->command('aset:lokal --periksa')->dailyAt('03:00');
        $schedule->command('permintaan:lepaskan-kedaluwarsa')
            ->everyTenMinutes()
            ->withoutOverlapping();
        $schedule->command('barang:tarik-makanan-kedaluwarsa')
            ->everyTenMinutes()
            ->withoutOverlapping();
        $schedule->command('pengambilan:ingatkan-terlambat')
            ->everyTenMinutes()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
