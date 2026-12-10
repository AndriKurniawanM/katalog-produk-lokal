<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMySqlFamily = in_array(DB::getDriverName(), ['mysql', 'mariadb']);

        // Helper driver-agnostik agar migrasi ini idempotent (aman dijalankan pada
        // database yang sudah memiliki index/foreign key tersebut, termasuk SQLite
        // yang dipakai test suite).
        $hasIndex = static function (string $table, string $index): bool {
            return collect(Schema::getIndexes($table))
                ->contains(fn (array $item) => ($item['name'] ?? null) === $index);
        };

        $hasForeignKey = static function (string $table, string $foreignKey): bool {
            return collect(Schema::getForeignKeys($table))
                ->contains(fn (array $item) => ($item['name'] ?? null) === $foreignKey);
        };

        // 1. Perbaikan tabel categories: pastikan kolom name VARCHAR(50) dan UNIQUE
        Schema::table('categories', function (Blueprint $table) use ($hasIndex) {
            $table->string('name', 50)->change();

            if (! $hasIndex('categories', 'categories_name_unique')) {
                $table->unique('name', 'categories_name_unique');
            }
        });

        // 2. Perbaikan tabel users:
        // - tambah is_active jika belum ada
        // - pastikan role menggunakan enum('operator', 'super_admin')
        // - ubah foreign key business_group_id menjadi RESTRICT (menggantikan SET NULL pada tabel lama)
        Schema::table('users', function (Blueprint $table) use ($hasForeignKey) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('password');
            }

            $table->enum('role', ['operator', 'super_admin'])->default('operator')->change();

            if ($hasForeignKey('users', 'users_business_group_id_foreign')) {
                $table->dropForeign(['business_group_id']);
            }

            $table->foreign('business_group_id')
                ->references('id')
                ->on('business_groups')
                ->restrictOnDelete();
        });

        // 3. Perbaikan tabel products:
        // - tambah kolom created_by foreign key ke users.id (RESTRICT) jika belum ada
        // - pastikan status enum('draft', 'active', 'archived')
        // - tambahkan composite index sesuai SRS §4.8
        Schema::table('products', function (Blueprint $table) use ($hasIndex) {
            if (! Schema::hasColumn('products', 'created_by')) {
                $table->foreignId('created_by')
                    ->after('category_id')
                    ->constrained('users')
                    ->restrictOnDelete();
            }

            $table->enum('status', ['draft', 'active', 'archived'])
                ->default('draft')
                ->change();

            foreach ([
                'products_status_created_at_index' => ['status', 'created_at'],
                'products_status_category_id_index' => ['status', 'category_id'],
                'products_business_group_id_status_index' => ['business_group_id', 'status'],
            ] as $indexName => $columns) {
                if (! $hasIndex('products', $indexName)) {
                    $table->index($columns, $indexName);
                }
            }
        });

        // CHECK constraint price >= 0 pada products
        if ($isMySqlFamily) {
            $checks = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.TABLE_CONSTRAINTS 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = 'products' 
                  AND CONSTRAINT_NAME = 'products_price_nonnegative_check' 
                  AND CONSTRAINT_TYPE = 'CHECK'
            ");

            if (empty($checks)) {
                DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_nonnegative_check CHECK (price >= 0)');
            }
        }

        // 4. Perbaikan tabel product_views: ubah CASCADE menjadi RESTRICT, tambah composite index
        Schema::table('product_views', function (Blueprint $table) use ($hasForeignKey, $hasIndex) {
            if ($hasForeignKey('product_views', 'product_views_product_id_foreign')) {
                $table->dropForeign(['product_id']);
            }

            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->restrictOnDelete();

            if (! $hasIndex('product_views', 'product_views_product_id_viewed_at_index')) {
                $table->index(['product_id', 'viewed_at'], 'product_views_product_id_viewed_at_index');
            }
        });

        // 5. Perbaikan tabel purchase_clicks: ubah CASCADE menjadi RESTRICT, tambah composite index
        Schema::table('purchase_clicks', function (Blueprint $table) use ($hasForeignKey, $hasIndex) {
            if ($hasForeignKey('purchase_clicks', 'purchase_clicks_product_id_foreign')) {
                $table->dropForeign(['product_id']);
            }

            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->restrictOnDelete();

            if (! $hasIndex('purchase_clicks', 'purchase_clicks_product_id_channel_clicked_at_index')) {
                $table->index(['product_id', 'channel', 'clicked_at'], 'purchase_clicks_product_id_channel_clicked_at_index');
            }
        });
    }

    public function down(): void
    {
        $isMySqlFamily = in_array(DB::getDriverName(), ['mysql', 'mariadb']);

        Schema::table('purchase_clicks', function (Blueprint $table) {
            $table->dropIndex('purchase_clicks_product_id_channel_clicked_at_index');
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->cascadeOnDelete();
        });

        Schema::table('product_views', function (Blueprint $table) {
            $table->dropIndex('product_views_product_id_viewed_at_index');
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->cascadeOnDelete();
        });

        if ($isMySqlFamily) {
            DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_price_nonnegative_check');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_created_at_index');
            $table->dropIndex('products_status_category_id_index');
            $table->dropIndex('products_business_group_id_status_index');

            if (Schema::hasColumn('products', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['business_group_id']);
            $table->foreign('business_group_id')
                ->references('id')
                ->on('business_groups')
                ->nullOnDelete();

            if (Schema::hasColumn('users', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_name_unique');
        });
    }
};
