<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add foreign key to data_regions → ftp_sources
        Schema::table('data_regions', function (Blueprint $table) {
            $table->foreign('ftp_source_id')
                ->references('id')
                ->on('ftp_sources')
                ->nullOnDelete();
        });

        // Add foreign key to price_stock_regions → ftp_sources
        Schema::table('price_stock_regions', function (Blueprint $table) {
            $table->foreign('ftp_source_id')
                ->references('id')
                ->on('ftp_sources')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('data_regions', function (Blueprint $table) {
            $table->dropForeign(['ftp_source_id']);
        });

        Schema::table('price_stock_regions', function (Blueprint $table) {
            $table->dropForeign(['ftp_source_id']);
        });
    }
};
