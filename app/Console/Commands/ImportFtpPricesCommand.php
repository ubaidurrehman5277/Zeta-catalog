<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPriceStockFtpImport;
use App\Models\PriceStockRegion;
use App\Models\ImportHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportFtpPricesCommand extends Command
{
    protected $signature = 'ftp:import-prices
                            {price_stock_region_id? : The ID of the price stock region (optional, imports all if not provided)}
                            {--historical : Import all historical files instead of just the latest}';

    protected $description = 'Import price and stock data from FTP server for specified or all price stock regions';

    public function handle()
    {
        $regionId = $this->argument('price_stock_region_id');
        $historical = $this->option('historical');

        if ($regionId) {
            // Import single region
            $this->importSingleRegion($regionId, $historical);
        } else {
            // Import all active regions
            $this->importAllRegions($historical);
        }

        return Command::SUCCESS;
    }

    /**
     * Import single price stock region
     */
    private function importSingleRegion($regionId, $historical)
    {
        try {
            $priceStockRegion = PriceStockRegion::with('ftpSource')->findOrFail($regionId);

            $this->info("Starting FTP import for: {$priceStockRegion->name}" . ($historical ? ' (historical mode)' : ''));

            // Validate FTP source
            if (!$priceStockRegion->ftpSource) {
                $this->error("FTP source not configured for region: {$priceStockRegion->name}");
                return;
            }

            // Create history record
            $history = ImportHistory::create([
                'user_id' => 1, // System user (adjust as needed)
                'region_id' => null,
                'filename' => ($historical ? 'Historical_' : 'Automated_') . 'FTP_' . $priceStockRegion->name . '_' . time() . '.xlsx',
                'status' => 0,
            ]);

            // Dispatch job
            ProcessPriceStockFtpImport::dispatch($priceStockRegion->id, $history->id, $historical);

            $this->info("Job dispatched for region: {$priceStockRegion->name} (History ID: {$history->id})");
            $this->info("Monitor progress: tail -f storage/logs/laravel.log");

        } catch (\Exception $e) {
            $this->error("Failed to import region {$regionId}: " . $e->getMessage());
            Log::error("Console FTP import failed", [
                'region_id' => $regionId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Import all active price stock regions
     */
    private function importAllRegions($historical)
    {
        $regions = PriceStockRegion::where('status', true)->with('ftpSource')->get();

        if ($regions->isEmpty()) {
            $this->warn("No active price stock regions found.");
            return;
        }

        $this->info("Found {$regions->count()} active regions. Starting imports..." . ($historical ? ' (historical mode)' : ''));

        foreach ($regions as $region) {
            if (!$region->ftpSource) {
                $this->warn("Skipping {$region->name}: No FTP source configured");
                continue;
            }

            $this->info("Importing: {$region->name}");

            $history = ImportHistory::create([
                'user_id' => 1,
                'region_id' => null,
                'filename' => ($historical ? 'Historical_' : 'Automated_') . 'FTP_' . $region->name . '_' . time() . '.xlsx',
                'status' => 0,
            ]);

            ProcessPriceStockFtpImport::dispatch($region->id, $history->id, $historical)
                ->delay(now()->addSeconds(10)); // Stagger jobs

            $this->info("✓ Queued: {$region->name} (History ID: {$history->id})");
        }

        $this->info("All import jobs dispatched. Monitor logs for progress.");
    }
}
