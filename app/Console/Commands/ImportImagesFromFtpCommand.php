<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Import\ImageImportOrchestratorService;
use App\Models\Store;
use Illuminate\Support\Facades\Log;

class ImportImagesFromFtpCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'import:images-ftp
                            {--store= : Store ID to import from}
                            {--all : Import for all active stores}';

    /**
     * The console command description.
     */
    protected $description = 'Import product images from FTP servers (scheduled/cron job)';

    protected $imageOrchestrator;

    public function __construct(ImageImportOrchestratorService $imageOrchestrator)
    {
        parent::__construct();
        $this->imageOrchestrator = $imageOrchestrator;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting FTP image import...');

        try {
            if ($this->option('all')) {
                $this->importAllStores();
            } elseif ($this->option('store')) {
                $this->importSingleStore($this->option('store'));
            } else {
                $this->error('Please specify either --store=ID or --all');
                return 1;
            }

            $this->info('Image import jobs queued successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error('Image import failed: ' . $e->getMessage());
            Log::error('Scheduled FTP image import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    /**
     * Import from all active stores
     */
    private function importAllStores(): void
    {
        $stores = Store::whereNotNull('ftp_host')
            ->whereNotNull('ftp_username')
            ->whereNotNull('ftp_password')
            ->with('region')
            ->get();

        if ($stores->isEmpty()) {
            $this->warn('No stores found with FTP configuration.');
            return;
        }

        $this->info("Found {$stores->count()} stores with FTP configuration.");

        foreach ($stores as $store) {
            try {
                $this->importStore($store);
                $this->info("✓ Queued image import for store: {$store->name}");
            } catch (\Exception $e) {
                $this->error("✗ Failed to queue image import for store {$store->name}: " . $e->getMessage());
                Log::error('Failed to queue store image import', [
                    'store_id' => $store->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Import from a single store
     */
    private function importSingleStore(int $storeId): void
    {
        $store = Store::with('region')->findOrFail($storeId);

        if (empty($store->ftp_host) || empty($store->ftp_username) || empty($store->ftp_password)) {
            throw new \Exception("Store {$store->name} does not have complete FTP configuration.");
        }

        $this->importStore($store);
        $this->info("✓ Queued image import for store: {$store->name}");
    }

    /**
     * Queue import for a specific store
     */
    private function importStore(Store $store): void
    {
        $this->imageOrchestrator->importFromStore($store->id, 1); // System user ID = 1
    }
}
