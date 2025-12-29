<?php

namespace App\Console\Commands;

use App\Models\UnifiedFtpImport;
use App\Models\Store;
use App\Models\DataRegion;
use App\Models\PriceStockRegion;
use App\Jobs\ProcessUnifiedFtpImportJob;
use Illuminate\Console\Command;

class ProcessUnifiedFtpImportsCommand extends Command
{
    protected $signature = 'ftp:process-unified-imports
                            {--source-id= : Specific FTP source ID to process}
                            {--all : Process all configured FTP sources}';

    protected $description = 'Process unified FTP imports (both product data and price/stock data)';

    public function handle()
    {
        $this->info('Starting unified FTP import process...');

        if ($this->option('all')) {
            $this->processAllSources();
        } elseif ($this->option('source-id')) {
            $this->processSpecificSource($this->option('source-id'));
        } else {
            $this->error('Please specify either --all or --source-id=X');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function processAllSources()
    {
        // Get all active FTP sources that have region mappings configured
        $ftpSources = Store::whereHas('region')
            ->with(['region'])
            ->get();

        if ($ftpSources->isEmpty()) {
            $this->warn('No FTP sources found with region mappings');
            return;
        }

        foreach ($ftpSources as $ftpSource) {
            $this->processSource($ftpSource);
        }

        $this->info('All FTP sources processed successfully');
    }

    private function processSpecificSource($sourceId)
    {
        $ftpSource = Store::find($sourceId);

        if (!$ftpSource) {
            $this->error("FTP source with ID {$sourceId} not found");
            return;
        }

        $this->processSource($ftpSource);
        $this->info("FTP source {$ftpSource->name} processed successfully");
    }

    private function processSource(Store $ftpSource)
    {
        $this->info("Processing FTP source: {$ftpSource->name}");

        // Get region mappings from configuration or database
        // You can customize this logic based on your needs
        $config = $this->getImportConfig($ftpSource);

        if (!$config) {
            $this->warn("No import configuration found for {$ftpSource->name}");
            return;
        }

        // Create import record
        $import = UnifiedFtpImport::create([
            'ftp_source_id' => $ftpSource->id,
            'user_id' => null, // System/cron triggered
            'trigger_type' => 'cron',
            'remote_file_path' => $config['remote_file_path'],
            'product_data_region_id' => $config['product_data_region_id'] ?? null,
            'price_stock_region_id' => $config['price_stock_region_id'] ?? null,
            'vendor_name' => $config['vendor_name'] ?? null,
            'status' => 'pending',
        ]);

        // Dispatch job
        ProcessUnifiedFtpImportJob::dispatch($import->id);

        $this->line("  ✓ Import job #{$import->id} queued");
    }

    private function getImportConfig(Store $ftpSource)
    {
        // Option 1: Get from configuration file
        $configFile = config('ftp_imports.' . $ftpSource->id);

        if ($configFile) {
            return $configFile;
        }

        // Option 2: Get from database (recommended)
        // You can add a 'ftp_import_configs' table or use JSON column in stores table

        // Option 3: Use convention-based defaults
        return [
            'remote_file_path' => '/daily_feed/' . date('Y-m-d') . '.csv',
            'product_data_region_id' => $ftpSource->region_id ?? null, // From existing stores table
            'price_stock_region_id' => PriceStockRegion::where('code', $ftpSource->region->code ?? '')->first()?->id,
            'vendor_name' => $ftpSource->name,
        ];
    }
}
