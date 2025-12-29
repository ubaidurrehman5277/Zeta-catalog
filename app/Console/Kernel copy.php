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
        // =====================================================
        // AUTOMATED FTP PRICE & STOCK IMPORTS
        // =====================================================

        // Option 1: Import ALL active price stock regions at once (recommended)
        // $schedule->command('ftp:import-prices')
        //     ->dailyAt('02:00')
        //     ->withoutOverlapping()
        //     ->onOneServer()
        //     ->emailOutputOnFailure(config('mail.admin_email'));

        $schedule->command('ftp:process-unified-imports --all')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->onOneServer();
        // Image imports (NEW)
        $schedule->command('import:images-ftp --all')
            ->dailyAt('03:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Option 2: Import specific regions at different times (if you prefer staggered imports)
        // Uncomment and adjust as needed:

        // $schedule->command('ftp:import-prices 1') // Region ID 1
        //     ->dailyAt('02:00')
        //     ->withoutOverlapping()
        //     ->onOneServer();

        // $schedule->command('ftp:import-prices 2') // Region ID 2
        //     ->dailyAt('03:00')
        //     ->withoutOverlapping()
        //     ->onOneServer();

        // =====================================================
        // CLEANUP TASKS
        // =====================================================

        // Clean up old import files (older than 30 days)
        $schedule->command('app:cleanup-old-imports')
            ->weekly()
            ->sundays()
            ->at('04:00')
            ->onOneServer();

        // =====================================================
        // OPTIONAL: DATABASE MAINTENANCE
        // =====================================================

        // Archive old price stock history (older than 6 months)
        // $schedule->command('pricestock:archive-old-history')
        //     ->monthly()
        //     ->onOneServer();

        // Clean up old import files (older than 30 days)
        $schedule->call(function () {
            $path = storage_path('app/unified_imports');
            if (is_dir($path)) {
                $files = glob($path . '/*');
                $now = time();
                foreach ($files as $file) {
                    if (is_file($file) && ($now - filemtime($file) >= 30 * 24 * 60 * 60)) {
                        unlink($file);
                    }
                }
            }
        })->daily();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
