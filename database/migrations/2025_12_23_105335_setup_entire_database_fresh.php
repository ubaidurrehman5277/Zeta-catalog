<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. password_reset_tokens
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // 2. failed_jobs
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        // 3. personal_access_tokens
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // 4. languages
        Schema::create('languages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->tinyInteger('is_default')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // 5. roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 6. permissions
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 7. role_permission
        Schema::create('role_permission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->boolean('can_create')->default(false);
            $table->boolean('can_view')->default(false);
            $table->boolean('can_update')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();
        });

        // 8. users
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable()->constrained('roles')->onDelete('set null');
            $table->rememberToken();
            $table->timestamps();
        });

        // 9. price_stock_regions (NO ftp_source_id FK yet)
        Schema::create('price_stock_regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->tinyInteger('status')->default(1);
            $table->string('email_to', 255)->nullable();
            $table->text('cc')->nullable();
            $table->unsignedBigInteger('ftp_source_id')->nullable();
            $table->timestamps();
        });

        // 10. data_regions (NO ftp_source_id FK yet)
        Schema::create('data_regions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->tinyInteger('status')->default(1);
            $table->string('email_to', 255)->nullable();
            $table->text('cc')->nullable();
            $table->unsignedBigInteger('ftp_source_id')->nullable();
            $table->enum('measurement_system', ['kg_cm', 'lbs_inches'])->default('kg_cm');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // 11. products
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sku', 100)->unique();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('created_at', 'idx_products_created');
            $table->index('updated_at', 'idx_products_updated');
        });

        // 12. attributes
        Schema::create('attributes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 100)->unique();
            $table->enum('backend_type', ['varchar', 'text', 'int', 'decimal']);
            $table->string('frontend_label', 255);
            $table->tinyInteger('is_translatable')->default(0);
            $table->tinyInteger('is_region_specific')->default(0);
            $table->tinyInteger('is_used_in_grid')->default(0);
            $table->tinyInteger('is_used_in_product_listing')->default(0);
            $table->tinyInteger('is_required')->default(0);
            $table->unsignedInteger('sort_order')->default(100);
            $table->tinyInteger('is_enabled')->default(1);
            $table->tinyInteger('is_locked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index(['is_enabled', 'is_required'], 'idx_attr_enabled_required');
            $table->index('sort_order', 'idx_attr_sort');
        });

        // 13. product_values_varchar
        Schema::create('product_values_varchar', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('attribute_id');
            $table->unsignedBigInteger('region_id')->default(0);
            $table->unsignedBigInteger('language_id')->default(0);
            $table->string('value', 255)->nullable();
            $table->tinyInteger('is_locked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');

            $table->unique(['product_id', 'attribute_id', 'region_id', 'language_id'], 'ux_pv_varchar_main');
            $table->index(['product_id', 'attribute_id', 'region_id', 'language_id'], 'idx_pv_varchar_product_attr_region_lang');
            $table->index(['attribute_id', 'region_id', 'language_id'], 'idx_pv_varchar_attr_region_lang');
            $table->index(['region_id', 'attribute_id'], 'idx_pv_varchar_region_attr');
            $table->fullText('value', 'ft_pv_varchar_value');
        });

        // 14. product_values_text
        Schema::create('product_values_text', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('attribute_id');
            $table->unsignedBigInteger('region_id')->default(0);
            $table->unsignedBigInteger('language_id')->default(0);
            $table->text('value')->nullable();
            $table->tinyInteger('is_locked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');

            $table->unique(['product_id', 'attribute_id', 'region_id', 'language_id'], 'ux_pv_text_main');
            $table->index(['product_id', 'attribute_id', 'region_id', 'language_id'], 'idx_pv_text_product_attr_region_lang');
            $table->index(['attribute_id', 'region_id', 'language_id'], 'idx_pv_text_attr_region_lang');
            $table->index(['region_id', 'attribute_id'], 'idx_pv_text_region_attr');
            $table->fullText('value', 'ft_pv_text_value');
        });

        // 15. product_values_int
        Schema::create('product_values_int', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('attribute_id');
            $table->unsignedBigInteger('region_id')->default(0);
            $table->unsignedBigInteger('language_id')->default(0);
            $table->integer('value')->nullable();
            $table->tinyInteger('is_locked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');

            $table->unique(['product_id', 'attribute_id', 'region_id', 'language_id'], 'ux_pv_int_main');
            $table->index(['product_id', 'attribute_id', 'region_id', 'language_id'], 'idx_pv_int_product_attr_region_lang');
            $table->index(['attribute_id', 'region_id', 'language_id'], 'idx_pv_int_attr_region_lang');
            $table->index(['region_id', 'attribute_id', 'value'], 'idx_pv_int_region_attr_val');
        });

        // 16. product_values_decimal
        Schema::create('product_values_decimal', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('attribute_id');
            $table->unsignedBigInteger('region_id')->default(0);
            $table->unsignedBigInteger('language_id')->default(0);
            $table->decimal('value', 12, 4)->nullable();
            $table->tinyInteger('is_locked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');

            $table->unique(['product_id', 'attribute_id', 'region_id', 'language_id'], 'ux_pv_decimal_main');
            $table->index(['product_id', 'attribute_id', 'region_id', 'language_id'], 'idx_pv_decimal_product_attr_region_lang');
            $table->index(['attribute_id', 'region_id', 'language_id'], 'idx_pv_decimal_attr_region_lang');
            $table->index(['region_id', 'attribute_id', 'value'], 'idx_pv_decimal_region_attr_val');
        });

        // 17. media_gallery
        Schema::create('media_gallery', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('file_path', 255);
            $table->string('file_hash', 64)->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->bigInteger('filesize')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // 18. product_region_data
        Schema::create('product_region_data', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('region_id');
            $table->tinyInteger('is_locked')->default(0);
            $table->unsignedBigInteger('locked_by')->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->string('lock_reason', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['product_id', 'region_id'], 'ux_product_region');
            $table->index(['region_id', 'is_locked'], 'idx_prd_region_locked');
            $table->index('is_locked', 'idx_prd_locked');
            $table->index('region_id', 'idx_prd_region');
            $table->index('product_id', 'idx_prd_product');

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('region_id')->references('id')->on('data_regions')->onDelete('cascade');
        });

        // 19. stores
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url')->unique();
            $table->string('contact_email')->nullable();
            $table->string('marketing_email')->nullable();
            $table->string('api_key')->nullable();
            $table->string('api_secret')->nullable();
            $table->boolean('is_api_active')->default(false);
            $table->timestamp('api_key_last_used')->nullable();
            $table->timestamps();
        });

        // 20. ftp_sources
        Schema::create('ftp_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('region_id')->constrained('data_regions')->cascadeOnDelete();
            $table->foreignId('price_stock_region_id')->constrained('price_stock_regions')->cascadeOnDelete();
            $table->string('protocol')->default('ftp');
            $table->string('host');
            $table->unsignedInteger('port')->default(21);
            $table->string('username');
            $table->text('password');
            $table->string('product_file_url')->nullable();
            $table->string('prices_file_url')->nullable();
            $table->timestamps();
        });

        // 21. product_media
        Schema::create('product_media', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('media_gallery_id');
            $table->foreignId('region_id')->nullable()->constrained('data_regions')->nullOnDelete();
            $table->tinyInteger('is_canonical')->default(0);
            $table->string('source_url', 255)->nullable();
            $table->enum('media_status', ['pending', 'fetched', 'failed'])->default('pending');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('media_gallery_id')->references('id')->on('media_gallery')->onDelete('cascade');

            $table->unique(['product_id', 'media_gallery_id', 'region_id'], 'ux_pm_product_media_region');
            $table->index(['product_id', 'media_gallery_id'], 'idx_pm_product_media');
            $table->index(['product_id', 'region_id'], 'idx_pm_product_region');
            $table->index('product_id', 'idx_pm_product');
            $table->index('media_gallery_id', 'idx_pm_media_gallery');
            $table->index('region_id', 'idx_pm_region');
        });

        // 22. import_histories
        Schema::create('import_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('region_id')->constrained('data_regions')->onDelete('cascade');
            $table->foreignId('price_stock_region_id')->constrained('price_stock_regions')->onDelete('cascade');
            $table->string('filename');
            $table->string('archived_path')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->string('type')->nullable();
            $table->enum('source_measurement_system', ['kg_cm', 'lbs_inches'])->nullable();
            $table->json('success_log')->nullable();
            $table->json('error_log')->nullable();
            $table->timestamps();
            $table->index(['created_at', 'region_id'], 'idx_imports_created_region');
            $table->index(['created_at', 'price_stock_region_id'], 'idx_imports_created_price_stock_region');
            $table->index('status', 'idx_imports_status');
        });

        // 23. product_lock_histories
        Schema::create('product_lock_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('locker_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('on_behalf_of_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('on_behalf_email')->nullable();
            $table->timestamp('locked_at')->useCurrent();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->json('locked_products')->nullable();
            $table->json('locked_attributes')->nullable();
            $table->enum('lock_type', ['full', 'regionwise', 'attribute-level'])->default('full');
            $table->enum('action', ['lock', 'unlock'])->default('lock');
            $table->foreignId('region_id')->nullable()->constrained('data_regions')->onDelete('set null');
            $table->timestamps();
            $table->index(['created_at', 'region_id'], 'idx_locks_created_region');
            $table->index(['lock_type', 'action'], 'idx_locks_type_action');
        });

        // 24. jobs
        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        // 25. notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->longText('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // 26. conversion_histories
        Schema::create('conversion_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('input_filename');
            $table->string('output_filename')->nullable();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('total_rows')->default(0);
            $table->integer('valid_rows')->default(0);
            $table->timestamps();
        });

        // 27. vendors
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // 28. manufacturers
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // 29. conditions
        Schema::create('conditions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // 30. current_price_stock
        Schema::create('current_price_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('price_stock_region_id')->constrained('price_stock_regions')->onDelete('cascade');
            $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturers')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->foreignId('condition_id')->constrained('conditions')->onDelete('cascade');
            $table->string('title', 500)->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('cost', 12, 2)->nullable();
            $table->decimal('price', 12, 2);
            $table->timestamp('last_updated')->useCurrent();

            $table->unique(['product_id', 'vendor_id', 'price_stock_region_id'], 'ux_cps_product_vendor_region');
            $table->index(['price_stock_region_id', 'last_updated'], 'idx_cps_region_updated');
            $table->index(['vendor_id', 'last_updated'], 'idx_cps_vendor_updated');
            $table->index(['manufacturer_id'], 'idx_cps_manufacturer');
            $table->index(['condition_id'], 'idx_cps_condition');
            $table->index('last_updated', 'idx_cps_last_updated');
        });

        // 31. price_stock_history
        Schema::create('price_stock_history', function (Blueprint $table) {

            $table->unsignedBigInteger('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('price_stock_region_id');
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('condition_id');

            $table->string('title', 500)->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('cost', 12, 2)->nullable();
            $table->decimal('price', 12, 2);
            $table->date('recorded_date');
            $table->timestamp('created_at')->useCurrent();

            // ✅ Composite Primary Key (MANDATORY)
            $table->primary(['id', 'recorded_date']);

            // ✅ Unique Key (OK)
            $table->unique(
                ['product_id', 'vendor_id', 'price_stock_region_id', 'recorded_date'],
                'ux_psh_product_vendor_region_date'
            );

            // Indexes
            $table->index(['product_id', 'recorded_date']);
            $table->index(['price_stock_region_id', 'recorded_date']);
            $table->index(['vendor_id', 'recorded_date']);
            $table->index(['manufacturer_id']);
        });

        DB::statement("
            ALTER TABLE price_stock_history
            PARTITION BY RANGE (TO_DAYS(recorded_date)) (
                PARTITION p_2025_01 VALUES LESS THAN (TO_DAYS('2025-02-01')),
                PARTITION p_2025_02 VALUES LESS THAN (TO_DAYS('2025-03-01')),
                PARTITION p_2025_03 VALUES LESS THAN (TO_DAYS('2025-04-01')),
                PARTITION p_2025_04 VALUES LESS THAN (TO_DAYS('2025-05-01')),
                PARTITION p_2025_05 VALUES LESS THAN (TO_DAYS('2025-06-01')),
                PARTITION p_2025_06 VALUES LESS THAN (TO_DAYS('2025-07-01')),
                PARTITION p_future VALUES LESS THAN MAXVALUE
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('price_stock_history');
        Schema::dropIfExists('current_price_stock');
        Schema::dropIfExists('conditions');
        Schema::dropIfExists('manufacturers');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('conversion_histories');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('product_lock_histories');
        Schema::dropIfExists('import_histories');
        Schema::dropIfExists('product_media');
        Schema::dropIfExists('ftp_sources');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('product_region_data');
        Schema::dropIfExists('media_gallery');
        Schema::dropIfExists('product_values_decimal');
        Schema::dropIfExists('product_values_int');
        Schema::dropIfExists('product_values_text');
        Schema::dropIfExists('product_values_varchar');
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('products');
        Schema::dropIfExists('data_regions');
        Schema::dropIfExists('price_stock_regions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('password_reset_tokens');
    }
};
