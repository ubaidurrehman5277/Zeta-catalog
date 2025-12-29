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
        // AUTOMATED FTP PRODUCT IMPORTS
        // =====================================================

        // Import products from all FTP sources
        $schedule->command('import:products-ftp --all')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->emailOutputOnFailure(config('mail.admin_email'));

        // =====================================================
        // AUTOMATED FTP PRICE & STOCK IMPORTS
        // =====================================================

        // Process unified price/stock imports
        $schedule->command('ftp:process-unified-imports --all')
            ->dailyAt('02:30')
            ->withoutOverlapping()
            ->onOneServer();

        // =====================================================
        // AUTOMATED FTP IMAGE IMPORTS
        // =====================================================

        // Import images from all FTP sources
        $schedule->command('import:images-ftp --all')
            ->dailyAt('03:00')
            ->withoutOverlapping()
            ->onOneServer();

        // =====================================================
        // AUTOMATED FTP LOCK IMPORTS (NEW)
        // =====================================================

        // Option 1: Import full locks from all FTP sources
        $schedule->command('import:locks-ftp --all --type=full --action=lock')
            ->weeklyOn(1, '04:00') // Every Monday at 4 AM
            ->withoutOverlapping()
            ->onOneServer();

        // Option 2: Import field locks from all FTP sources
        $schedule->command('import:locks-ftp --all --type=field --action=lock')
            ->weeklyOn(1, '04:30') // Every Monday at 4:30 AM
            ->withoutOverlapping()
            ->onOneServer();

        // Option 3: Import locks from specific FTP source
        // Uncomment and adjust as needed:
        // $schedule->command('import:locks-ftp --ftp-source=1 --type=full --action=lock')
        //     ->dailyAt('05:00')
        //     ->withoutOverlapping()
        //     ->onOneServer();

        // =====================================================
        // CLEANUP TASKS
        // =====================================================

        // Clean up old import files (older than 30 days)
        $schedule->command('app:cleanup-old-imports')
            ->weekly()
            ->sundays()
            ->at('05:00')
            ->onOneServer();

        // Clean up old unified import files
        $schedule->call(function () {
            $paths = [
                storage_path('app/unified_imports'),
                storage_path('app/imports/locks'),
                storage_path('app/ftp_downloads/locks')
            ];

            foreach ($paths as $path) {
                if (is_dir($path)) {
                    $files = glob($path . '/*');
                    $now = time();
                    foreach ($files as $file) {
                        if (is_file($file) && ($now - filemtime($file) >= 30 * 24 * 60 * 60)) {
                            unlink($file);
                        }
                    }
                }
            }
        })->daily()->at('06:00');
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
