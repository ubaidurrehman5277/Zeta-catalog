<?php

namespace App\Console\Commands;

use App\Services\ProductFlatSyncService;
use Illuminate\Console\Command;

class ProductFlatSyncCommand extends Command
{
    protected $signature = 'products:sync-flat
                            {--full : Perform full sync (rebuild entire table)}
                            {--product= : Sync specific product ID}
                            {--region= : Sync specific region ID (requires --product)}';

    protected $description = 'Sync product flat table from EAV data';

    public function handle(ProductFlatSyncService $syncService)
    {
        if ($this->option('full')) {
            $this->info('Starting full flat table sync...');
            $bar = $this->output->createProgressBar();
            $bar->start();

            $result = $syncService->fullSync();

            $bar->finish();
            $this->newLine(2);

            if ($result['success']) {
                $this->info("✓ Full sync completed!");
                $this->table(
                    ['Metric', 'Value'],
                    [
                        ['Products Synced', number_format($result['synced'])],
                        ['Duration', $result['duration'] . 's'],
                    ]
                );
            } else {
                $this->error('✗ Full sync failed: ' . $result['error']);
                return 1;
            }
        } elseif ($productId = $this->option('product')) {
            $regionId = $this->option('region');

            if ($regionId) {
                $this->info("Syncing product {$productId} for region {$regionId}...");
                $syncService->syncProductRegion($productId, $regionId);
                $this->info('✓ Product-region synced successfully!');
            } else {
                $this->info("Syncing product {$productId} for all regions...");
                $syncService->syncProduct($productId);
                $this->info('✓ Product synced for all regions!');
            }
        } else {
            $this->error('Please specify sync option: --full, --product=ID');
            return 1;
        }

        return 0;
    }
}
