<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Super Admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Editor', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'Viewer', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 2. Permissions
        // 2. Permissions (FULL LIST)
        $permissions = [
            'dashboard',
            'products',
            'import-export',
            'import-export-ftp',
            'csv-converter',
            'product-images',
            'import-export-csv-image',
            'import-export-ftp-image',
            'product-locks',
            'field-locks',
            'import-export-lock',
            'import-export-lock-field-level',
            'import-history',
            'locking-history',
            'unlock-history',
            'image-history',
            'languages',
            'regions',
            'users',
            'roles',
            'permissions',
            'attribute',
            'settings',
            'stores',
            'ftp-sources',
            'attributes',
            'vendors',
            'manufacturers',
            'conditions',
            'price-stock',
            'price-stock-regions',
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->insert([
                'name' => $perm,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Assign ALL permissions to Super Admin & Admin
        $permissionIds = DB::table('permissions')->pluck('id');

        foreach ([1, 2] as $roleId) { // 1 = Super Admin, 2 = Admin
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permission')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'can_create' => true,
                    'can_view' => true,
                    'can_update' => true,
                    'can_delete' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 4. Users
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Super Admin',
                'email' => 'admin@productbank.com',
                'password' => Hash::make('password'),
                'role_id' => 1,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'name' => 'Admin User',
                'email' => 'admin@gmail.com',
                'password' => Hash::make('12345'),
                'role_id' => 2, // Admin
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 5. Languages
        DB::table('languages')->insert([
            ['code' => 'en_US', 'name' => 'English', 'is_default' => 1, 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'fr_FR', 'name' => 'French', 'is_default' => 0, 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 6. Price Stock Regions (NO ftp_source_id yet)
        DB::table('price_stock_regions')->insert([
            [
                'id' => 1,
                'code' => 'KJ_PRICE',
                'name' => 'Kijero Price Region',
                'status' => 1,
                'email_to' => 'ubaid@zetaent.com',
                'cc' => 'obaidurrehman841@gmail.com',
                'ftp_source_id' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'code' => 'OT_PRICE',
                'name' => 'Others Price Region',
                'status' => 1,
                'email_to' => 'ubaid@zetaent.com',
                'cc' => 'obaidurrehman842@gmail.com',
                'ftp_source_id' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ]);

        // 7. Data Regions (NO ftp_source_id yet)
        DB::table('data_regions')->insert([
            [
                'id' => 1,
                'code' => 'KJ',
                'name' => 'Kijero',
                'email_to' => 'ubaid@zetaent.com',
                'cc' => 'obaidurrehman841@gmail.com',
                'status' => 1,
                'ftp_source_id' => null,
                'measurement_system' => 'kg_cm',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'code' => 'OT',
                'name' => 'Others',
                'email_to' => 'ubaid@zetaent.com',
                'cc' => 'obaidurrehman842@gmail.com',
                'status' => 1,
                'ftp_source_id' => null,
                'measurement_system' => 'kg_cm',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ]);

        // 8. FTP Sources
        $ftpKJ = DB::table('ftp_sources')->insertGetId([
            'name' => 'Kijero FTP Source',
            'region_id' => 1,
            'price_stock_region_id' => 1,
            'protocol' => 'ftp',
            'host' => 'ftp.zetaent.com',
            'port' => 21,
            'username' => 'zetaProduct_bank@zetaent.com',
            'password' => 'Z6Fc#JfRO+(K3mcZ',
            'product_file_url' => '/products/kijero_feed.csv',
            'prices_file_url' => '/prices/kijero_prices.csv',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ftpOT = DB::table('ftp_sources')->insertGetId([
            'name' => 'Others FTP Source',
            'region_id' => 2,
            'price_stock_region_id' => 2,
            'protocol' => 'ftp',
            'host' => 'ftp.example.com',
            'port' => 21,
            'username' => 'ftpuser',
            'password' => 'change-me',
            'product_file_url' => '/products/others_feed.csv',
            'prices_file_url' => '/prices/others_prices.csv',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update regions with ftp_source_id
        DB::table('data_regions')->where('id', 1)->update(['ftp_source_id' => $ftpKJ]);
        DB::table('data_regions')->where('id', 2)->update(['ftp_source_id' => $ftpOT]);
        DB::table('price_stock_regions')->where('id', 1)->update(['ftp_source_id' => $ftpKJ]);
        DB::table('price_stock_regions')->where('id', 2)->update(['ftp_source_id' => $ftpOT]);

        // 9. Stores
        DB::table('stores')->insert([
            [
                'name' => 'Kijero Store',
                'url' => 'https://kijero.com',
                'contact_email' => 'contact@kijero.com',
                'marketing_email' => 'marketing@kijero.com',
                'api_key' => null,
                'api_secret' => null,
                'is_api_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Others Store',
                'url' => 'https://others.com',
                'contact_email' => 'contact@others.com',
                'marketing_email' => 'marketing@others.com',
                'api_key' => null,
                'api_secret' => null,
                'is_api_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 10. Attributes
        $attributes = [
            ['code' => 'title', 'backend_type' => 'varchar', 'frontend_label' => 'Title', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 1, 'is_used_in_product_listing' => 1, 'is_required' => 1, 'sort_order' => 10],
            ['code' => 'description', 'backend_type' => 'text', 'frontend_label' => 'Description', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 1, 'is_required' => 0, 'sort_order' => 20],
            ['code' => 'short_description', 'backend_type' => 'text', 'frontend_label' => 'Short Description', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 1, 'is_required' => 0, 'sort_order' => 30],
            ['code' => 'meta_title', 'backend_type' => 'varchar', 'frontend_label' => 'Meta Title', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 40],
            ['code' => 'meta_description', 'backend_type' => 'text', 'frontend_label' => 'Meta Description', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 50],
            ['code' => 'url_key', 'backend_type' => 'varchar', 'frontend_label' => 'URL Key', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 1, 'is_used_in_product_listing' => 0, 'is_required' => 1, 'sort_order' => 60],
            ['code' => 'technical_details', 'backend_type' => 'text', 'frontend_label' => 'Technical Details', 'is_translatable' => 1, 'is_region_specific' => 1, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 70],
            ['code' => 'weight', 'backend_type' => 'decimal', 'frontend_label' => 'Weight', 'is_translatable' => 0, 'is_region_specific' => 0, 'is_used_in_grid' => 1, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 80],
            ['code' => 'length', 'backend_type' => 'decimal', 'frontend_label' => 'Length', 'is_translatable' => 0, 'is_region_specific' => 0, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 90],
            ['code' => 'width', 'backend_type' => 'decimal', 'frontend_label' => 'Width', 'is_translatable' => 0, 'is_region_specific' => 0, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 100],
            ['code' => 'height', 'backend_type' => 'decimal', 'frontend_label' => 'Height', 'is_translatable' => 0, 'is_region_specific' => 0, 'is_used_in_grid' => 0, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 110],
            ['code' => 'ean', 'backend_type' => 'varchar', 'frontend_label' => 'EAN', 'is_translatable' => 0, 'is_region_specific' => 0, 'is_used_in_grid' => 1, 'is_used_in_product_listing' => 0, 'is_required' => 0, 'sort_order' => 120],
        ];

        foreach ($attributes as $attr) {
            DB::table('attributes')->insert(array_merge($attr, [
                'is_enabled' => 1,
                'is_locked' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }

        // 11. Vendors
        DB::table('vendors')->insert([
            ['name' => 'Default Vendor', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Amazon', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'eBay', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 12. Manufacturers
        DB::table('manufacturers')->insert([
            ['name' => 'Generic Manufacturer', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Apple', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Samsung', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 13. Conditions
        DB::table('conditions')->insert([
            ['name' => 'New', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Used', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Refurbished', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Like New', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 14. Products
        DB::table('products')->insert([
            ['sku' => 'SKU001', 'created_at' => now(), 'updated_at' => now()],
            ['sku' => 'SKU002', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 15. Media Gallery
        DB::table('media_gallery')->insert([
            ['file_path' => '/media/products/sku001_img1.jpg', 'file_hash' => 'abc123', 'width' => 800, 'height' => 800, 'filesize' => 204800, 'created_at' => now(), 'updated_at' => now()],
            ['file_path' => '/media/products/sku001_img2.jpg', 'file_hash' => 'def456', 'width' => 800, 'height' => 800, 'filesize' => 205000, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 16. Product Media
        DB::table('product_media')->insert([
            ['product_id' => 1, 'media_gallery_id' => 1, 'region_id' => 1, 'is_canonical' => 1, 'source_url' => 'https://cdn.site.com/img1.jpg', 'media_status' => 'fetched', 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 1, 'media_gallery_id' => 2, 'region_id' => 1, 'is_canonical' => 0, 'source_url' => 'https://cdn.site.com/img2.jpg', 'media_status' => 'fetched', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 17. Product Region Data
        DB::table('product_region_data')->insert([
            ['product_id' => 1, 'region_id' => 1, 'is_locked' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 1, 'region_id' => 2, 'is_locked' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 2, 'region_id' => 1, 'is_locked' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => 2, 'region_id' => 2, 'is_locked' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
