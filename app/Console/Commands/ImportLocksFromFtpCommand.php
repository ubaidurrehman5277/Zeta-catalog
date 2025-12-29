<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Import\LockImportOrchestratorService;
use App\Models\FtpSource;
use Illuminate\Support\Facades\Log;

class ImportLocksFromFtpCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'import:locks-ftp
                            {--ftp-source= : FTP Source ID to import from}
                            {--type=full : Lock type (full or field)}
                            {--action=lock : Action to perform (lock or unlock)}
                            {--all : Import from all configured FTP sources}';

    /**
     * The console command description.
     */
    protected $description = 'Import product locks from configured FTP sources (scheduled/cron job)';

    protected $lockOrchestrator;

    public function __construct(LockImportOrchestratorService $lockOrchestrator)
    {
        parent::__construct();
        $this->lockOrchestrator = $lockOrchestrator;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting scheduled lock FTP import...');

        $type = $this->option('type');
        $action = $this->option('action');

        if (!in_array($type, ['full', 'field'])) {
            $this->error('Invalid type. Use --type=full or --type=field');
            return 1;
        }

        if (!in_array($action, ['lock', 'unlock'])) {
            $this->error('Invalid action. Use --action=lock or --action=unlock');
            return 1;
        }

        try {
            if ($this->option('all')) {
                $this->importAllFtpSources($type, $action);
            } elseif ($this->option('ftp-source')) {
                $this->importSingleFtpSource($this->option('ftp-source'), $type, $action);
            } else {
                $this->error('Please specify either --ftp-source=ID or --all');
                return 1;
            }

            $this->info('All lock import jobs queued successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error('Import failed: ' . $e->getMessage());
            Log::error('Scheduled lock FTP import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    /**
     * Import from all FTP sources
     */
    private function importAllFtpSources(string $type, string $action): void
    {
        $ftpSources = FtpSource::whereNotNull('product_file_url')
            ->whereNotNull('host')
            ->whereNotNull('username')
            ->whereNotNull('password')
            ->whereNotNull('region_id')
            ->with('region')
            ->get();

        if ($ftpSources->isEmpty()) {
            $this->warn('No FTP sources found with valid configuration.');
            return;
        }

        $this->info("Found {$ftpSources->count()} FTP source(s) configured for lock import.");

        foreach ($ftpSources as $ftpSource) {
            try {
                $this->queueImportFromFtpSource($ftpSource, $type, $action);
                $this->info("✓ Queued {$type} {$action} import for FTP source: {$ftpSource->name} (Region: {$ftpSource->region->name})");
            } catch (\Exception $e) {
                $this->error("✗ Failed to queue import for FTP source '{$ftpSource->name}': " . $e->getMessage());
                Log::error('Failed to queue FTP source lock import', [
                    'ftp_source_id' => $ftpSource->id,
                    'type' => $type,
                    'action' => $action,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Import from a single FTP source
     */
    private function importSingleFtpSource(int $ftpSourceId, string $type, string $action): void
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

        $this->queueImportFromFtpSource($ftpSource, $type, $action);
        $this->info("✓ Queued {$type} {$action} import for FTP source: {$ftpSource->name}");
    }

    /**
     * Queue the actual import job using the orchestrator
     */
    private function queueImportFromFtpSource(FtpSource $ftpSource, string $type, string $action): void
    {
        $options = [
            'on_behalf' => false,
            'on_behalf_user_id' => null,
            'subject' => "Scheduled {$type} {$action} import",
            'message' => "Automated import from FTP source: {$ftpSource->name}",
        ];

        if ($type === 'full') {
            $this->lockOrchestrator->fullLockFromSchedule(
                $ftpSource->id,
                $action,
                $options
            );
        } else {
            $this->lockOrchestrator->fieldLockFromSchedule(
                $ftpSource->id,
                $action,
                $options
            );
        }
    }
}
