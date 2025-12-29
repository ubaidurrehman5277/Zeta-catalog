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
                            {price_stock_region_id? : The ID of the price stock region (optional, imports all if not provided)}';

    protected $description = 'Import price and stock data from FTP server for specified or all price stock regions';

    public function handle()
    {
        $regionId = $this->argument('price_stock_region_id');

        if ($regionId) {
            // Import single region
            $this->importSingleRegion($regionId);
        } else {
            // Import all active regions
            $this->importAllRegions();
        }

        return Command::SUCCESS;
    }

    /**
     * Import single price stock region
     */
    private function importSingleRegion($regionId)
    {
        try {
            $priceStockRegion = PriceStockRegion::with('ftpSource')->findOrFail($regionId);

            $this->info("Starting FTP import for: {$priceStockRegion->name}");

            // Validate FTP source
            if (!$priceStockRegion->ftpSource) {
                $this->error("FTP source not configured for region: {$priceStockRegion->name}");
                return;
            }

            // Create history record
            $history = ImportHistory::create([
                'user_id' => 1, // System user (adjust as needed)
                'region_id' => null,
                'filename' => 'Automated_FTP_' . $priceStockRegion->name . '_' . time() . '.xlsx',
                'status' => 0,
            ]);

            // Dispatch job
            ProcessPriceStockFtpImport::dispatch($priceStockRegion->id, $history->id);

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
    private function importAllRegions()
    {
        $regions = PriceStockRegion::where('status', true)->with('ftpSource')->get();

        if ($regions->isEmpty()) {
            $this->warn("No active price stock regions found.");
            return;
        }

        $this->info("Found {$regions->count()} active regions. Starting imports...");

        foreach ($regions as $region) {
            if (!$region->ftpSource) {
                $this->warn("Skipping {$region->name}: No FTP source configured");
                continue;
            }

            $this->info("Importing: {$region->name}");

            $history = ImportHistory::create([
                'user_id' => 1,
                'region_id' => null,
                'filename' => 'Automated_FTP_' . $region->name . '_' . time() . '.xlsx',
                'status' => 0,
            ]);

            ProcessPriceStockFtpImport::dispatch($region->id, $history->id)
                ->delay(now()->addSeconds(10)); // Stagger jobs

            $this->info("✓ Queued: {$region->name} (History ID: {$history->id})");
        }

        $this->info("All import jobs dispatched. Monitor logs for progress.");
    }
}
