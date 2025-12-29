<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_flat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku', 100)->index();
            $table->foreignId('region_id')->constrained('data_regions')->cascadeOnDelete();
            $table->boolean('is_locked')->default(false)->index();
            $table->string('region_name', 100)->nullable();
            $table->string('measurement_system', 20)->default('kg_cm');
            $table->timestamps();

            $table->unique(['product_id', 'region_id'], 'ux_product_region');
            $table->index(['region_id', 'sku'], 'idx_region_sku');
            $table->index(['sku', 'region_id'], 'idx_sku_region');
        });

        // Add dynamic columns based on attributes
        $this->addDynamicColumns();

        // Add dynamic indexes
        $this->addDynamicIndexes();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_flat');
    }

    private function addDynamicColumns(): void
    {
        $attributes = DB::table('attributes')
            ->where('is_enabled', 1)
            ->orderBy('sort_order')
            ->get(['code', 'backend_type']);

        Schema::table('product_flat', function (Blueprint $table) use ($attributes) {
            foreach ($attributes as $attribute) {
                $columnName = $attribute->code;

                if (Schema::hasColumn('product_flat', $columnName)) {
                    continue;
                }

                switch ($attribute->backend_type) {
                    case 'varchar':
                        $table->string($columnName, 255)->nullable();
                        break;
                    case 'text':
                        $table->text($columnName)->nullable();
                        break;
                    case 'int':
                        $table->integer($columnName)->nullable();
                        break;
                    case 'decimal':
                        $table->decimal($columnName, 12, 4)->nullable();
                        break;
                    default:
                        $table->string($columnName, 255)->nullable();
                }
            }
        });
    }

    private function addDynamicIndexes(): void
    {
        $indexableAttributes = DB::table('attributes')
            ->where('is_enabled', 1)
            ->where('backend_type', 'varchar')
            ->whereIn('code', ['title', 'url_key', 'ean', 'meta_title'])
            ->pluck('code');

        Schema::table('product_flat', function (Blueprint $table) use ($indexableAttributes) {
            foreach ($indexableAttributes as $attrCode) {
                if (Schema::hasColumn('product_flat', $attrCode)) {
                    $indexName = 'idx_' . substr($attrCode, 0, 10);
                    $table->index($attrCode, $indexName);
                }
            }
        });
    }
};
