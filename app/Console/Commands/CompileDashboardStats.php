<?php

namespace App\Console\Commands;

use App\Services\DashboardStatsService;
use Illuminate\Console\Command;

/**
 * Compile dashboard statistics
 */
class CompileDashboardStats extends Command
{
    protected $signature = 'dashboard:compile
                            {--region= : Compile for specific region ID}
                            {--quick : Quick refresh (only fast-changing stats)}';

    protected $description = 'Compile dashboard statistics for instant loading';

    public function handle(DashboardStatsService $service)
    {
        if ($this->option('quick')) {
            $this->info('Running quick refresh...');
            $service->quickRefresh();
            $this->info('✓ Quick refresh completed!');
            return 0;
        }

        if ($regionId = $this->option('region')) {
            $this->info("Compiling stats for region {$regionId}...");
            $service->compileForRegion($regionId);
            $this->info('✓ Region stats compiled!');
            return 0;
        }

        $this->info('Compiling stats for all regions...');
        $bar = $this->output->createProgressBar();
        $bar->start();

        $result = $service->compileAll();

        $bar->finish();
        $this->newLine(2);

        if ($result['success']) {
            $this->info('✓ Dashboard stats compiled successfully!');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Regions Compiled', $result['compiled']],
                    ['Duration', $result['duration'] . 's'],
                ]
            );
        } else {
            $this->error('✗ Compilation failed: ' . $result['error']);
            return 1;
        }

        return 0;
    }
}

// ============================================

namespace App\Console\Commands;

use App\Services\ProductFlatSyncService;
use Illuminate\Console\Command;

/**
 * Sync product flat table
 */
class SyncProductFlat extends Command
{
    protected $signature = 'products:sync-flat
                            {--full : Full sync (rebuild entire table)}
                            {--product= : Sync specific product ID}
                            {--region= : Sync specific region (requires --product)}';

    protected $description = 'Sync product flat table from EAV';

    public function handle(ProductFlatSyncService $service)
    {
        if ($this->option('full')) {
            $this->info('Starting full flat table sync...');
            $bar = $this->output->createProgressBar();
            $bar->start();

            $result = $service->fullSync();

            $bar->finish();
            $this->newLine(2);

            if ($result['success']) {
                $this->info('✓ Full sync completed!');
                $this->table(
                    ['Metric', 'Value'],
                    [
                        ['Products Synced', number_format($result['synced'])],
                        ['Duration', $result['duration'] . 's'],
                    ]
                );
            } else {
                $this->error('✗ Sync failed: ' . $result['error']);
                return 1;
            }
        } elseif ($productId = $this->option('product')) {
            $regionId = $this->option('region');

            if ($regionId) {
                $this->info("Syncing product {$productId} for region {$regionId}...");
                $service->syncProductRegion($productId, $regionId);
            } else {
                $this->info("Syncing product {$productId} for all regions...");
                $service->syncProduct($productId);
            }

            $this->info('✓ Sync completed!');
        } else {
            $this->error('Please specify: --full or --product=ID');
            return 1;
        }

        return 0;
    }
}

// ============================================

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add new attribute column to flat table
 */
class AddAttributeToFlat extends Command
{
    protected $signature = 'flat:add-attribute {attribute_code}';

    protected $description = 'Add new attribute column to product_flat table';

    public function handle()
    {
        $code = $this->argument('attribute_code');

        // Get attribute details
        $attribute = DB::table('attributes')
            ->where('code', $code)
            ->where('is_enabled', 1)
            ->first();

        if (!$attribute) {
            $this->error("Attribute '{$code}' not found or not enabled!");
            return 1;
        }

        // Check if column already exists
        if (Schema::hasColumn('product_flat', $code)) {
            $this->warn("Column '{$code}' already exists in product_flat table!");
            return 0;
        }

        // Add column based on backend_type
        Schema::table('product_flat', function ($table) use ($attribute) {
            switch ($attribute->backend_type) {
                case 'varchar':
                    $table->string($attribute->code, 255)->nullable();
                    break;
                case 'text':
                    $table->text($attribute->code)->nullable();
                    break;
                case 'int':
                    $table->integer($attribute->code)->nullable();
                    break;
                case 'decimal':
                    $table->decimal($attribute->code, 12, 4)->nullable();
                    break;
            }
        });

        $this->info("✓ Column '{$code}' added to product_flat table!");

        // Ask to populate
        if ($this->confirm('Populate this column with existing data?', true)) {
            $this->info('Syncing data...');
            
            $count = DB::table('product_flat')->count();
            $bar = $this->output->createProgressBar($count);
            
            DB::table('product_flat')->orderBy('id')->chunk(1000, function($rows) use ($attribute, $bar) {
                foreach ($rows as $row) {
                    $table = "product_values_{$attribute->backend_type}";
                    $regionId = $attribute->is_region_specific ? $row->region_id : 0;
                    $languageId = $attribute->is_translatable ? 1 : 0;
                    
                    $value = DB::table($table)
                        ->where('product_id', $row->product_id)
                        ->where('attribute_id', $attribute->id)
                        ->where('region_id', $regionId)
                        ->where('language_id', $languageId)
                        ->value('value');
                    
                    if ($value !== null) {
                        DB::table('product_flat')
                            ->where('id', $row->id)
                            ->update([$attribute->code => $value]);
                    }
                    
                    $bar->advance();
                }
            });
            
            $bar->finish();
            $this->newLine();
            $this->info('✓ Data populated!');
        }

        return 0;
    }
}