<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Import\ImportOrchestratorService;
use App\Models\FtpSource;
use App\Models\Region;
use Illuminate\Support\Facades\Log;

class ImportProductsFromFtpCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'import:products-ftp
                            {--ftp-source= : FTP Source ID to import from}
                            {--region= : Region ID to filter FTP sources (optional)}
                            {--all : Import from all configured product FTP sources}';

    /**
     * The console command description.
     */
    protected $description = 'Import products from configured FTP sources (scheduled/cron job)';

    protected $importOrchestrator;

    public function __construct(ImportOrchestratorService $importOrchestrator)
    {
        parent::__construct();
        $this->importOrchestrator = $importOrchestrator;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting scheduled product FTP import...');

        try {
            if ($this->option('all')) {
                $this->importAllFtpSources();
            } elseif ($this->option('ftp-source')) {
                $this->importSingleFtpSource($this->option('ftp-source'));
            } else {
                $this->error('Please specify either --ftp-source=ID or --all');
                $this->line('Use --region=ID to limit --all to a specific region.');
                return 1;
            }

            $this->info('All product import jobs queued successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error('Import failed: ' . $e->getMessage());
            Log::error('Scheduled product FTP import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    /**
     * Import from all FTP sources configured for products
     */
    private function importAllFtpSources(): void
    {
        $query = FtpSource::whereNotNull('product_file_url')
            ->whereNotNull('host')
            ->whereNotNull('username')
            ->whereNotNull('password')
            ->with('region');

        // Optional: filter by region if --region is provided
        if ($this->option('region')) {
            $query->where('region_id', $this->option('region'));
        }

        $ftpSources = $query->get();

        if ($ftpSources->isEmpty()) {
            $this->warn('No FTP sources found with product_file_url and valid credentials.');
            return;
        }

        $this->info("Found {$ftpSources->count()} FTP source(s) configured for product import.");

        foreach ($ftpSources as $ftpSource) {
            try {
                $this->queueImportFromFtpSource($ftpSource);
                $this->info("✓ Queued import for FTP source: {$ftpSource->name} (Region: {($ftpSource->region?->name) ?? 'N/A'})");
            } catch (\Exception $e) {
                $this->error("✗ Failed to queue import for FTP source '{$ftpSource->name}': " . $e->getMessage());
                Log::error('Failed to queue FTP source product import', [
                    'ftp_source_id' => $ftpSource->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Import from a single FTP source
     */
    private function importSingleFtpSource(int $ftpSourceId): void
    {
        $ftpSource = FtpSource::with('region')->findOrFail($ftpSourceId);

        if (empty($ftpSource->product_file_url)) {
            throw new \Exception("FTP source '{$ftpSource->name}' has no product_file_url configured.");
        }

        if (empty($ftpSource->host) || empty($ftpSource->username) || empty($ftpSource->password)) {
            throw new \Exception("FTP source '{$ftpSource->name}' has incomplete credentials.");
        }

        if (!$ftpSource->region_id) {
            throw new \Exception("FTP source '{$ftpSource->name}' is not linked to a region.");
        }

        $this->queueImportFromFtpSource($ftpSource);
        $this->info("✓ Queued import for FTP source: {$ftpSource->name}");
    }

    /**
     * Queue the actual import job using the orchestrator
     */
    private function queueImportFromFtpSource(FtpSource $ftpSource): void
    {
        $ftpConfig = [
            'host' => $ftpSource->host,
            'port' => $ftpSource->port ?? 21,
            'username' => $ftpSource->username,
            'password' => $ftpSource->password,
            'passive' => true,
        ];

        $remotePath = $ftpSource->product_file_url;

        // Use the scheduled method (assumes it exists in your orchestrator)
        // If you don't have importFromSchedule(), just use importFromFtp() with null user_id
        $this->importOrchestrator->importFromSchedule(
            $ftpConfig,
            $ftpSource->region_id,
            $remotePath
        );
    }
}
