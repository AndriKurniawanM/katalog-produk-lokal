<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_group_id')
                ->constrained('business_groups')
                ->restrictOnDelete();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            // Pembuat awal wajib dicatat. Atribut ini diisi oleh backend, bukan dari form.
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('image', 255)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('shopee_url', 255)->nullable();

            $table->enum('status', ['Draft', 'Aktif', 'Arsip'])
                ->default('Draft');

            $table->boolean('featured')->default(false);
            $table->timestamps();
        });

        // MySQL 8.0.16+ / MariaDB 10.2+ menegakkan CHECK.
        // Validasi Laravel (FormRequest) tetap wajib sebagai lapisan utama.
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE products ADD CONSTRAINT products_price_nonnegative_check CHECK (price >= 0)'
            );
        }
    }

    public function down(): void
    {
        // Constraint ikut terhapus ketika tabel dihapus.
        Schema::dropIfExists('products');
    }
};
