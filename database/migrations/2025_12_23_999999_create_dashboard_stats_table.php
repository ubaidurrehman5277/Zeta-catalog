<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('region_id')->default(0)->index();

            // Overview Stats
            $table->integer('total_regions')->default(0);
            $table->integer('total_products')->default(0);
            $table->integer('complete_products')->default(0);
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->integer('total_users')->default(0);

            // Secondary Stats
            $table->integer('ftp_stores')->default(0);
            $table->integer('new_products_today')->default(0);
            $table->integer('locked_products_today')->default(0);

            // Locking Stats
            $table->integer('full_locks')->default(0);
            $table->decimal('full_locks_percentage', 5, 2)->default(0);
            $table->integer('regionwise_locks')->default(0);
            $table->decimal('regionwise_locks_percentage', 5, 2)->default(0);
            $table->integer('attribute_locks')->default(0);
            $table->decimal('attribute_locks_percentage', 5, 2)->default(0);
            $table->integer('unlocked_products')->default(0);
            $table->decimal('unlocked_percentage', 5, 2)->default(0);
            $table->integer('total_locked')->default(0);

            // Data Completion (stored as JSON)
            $table->json('data_completion')->nullable();

            // Recent Activities & Imports (stored as JSON)
            $table->json('recent_activities')->nullable();
            $table->json('recent_imports')->nullable();

            $table->timestamp('compiled_at')->useCurrent();
            $table->timestamps();

            // Unique per region
            $table->unique('region_id', 'ux_dashboard_region');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_stats');
    }
};
