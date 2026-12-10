<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['operator', 'super_admin'])
                ->default('operator');

            $table->boolean('is_active')->default(true);

            // NULL hanya diperbolehkan untuk Super Admin.
            // Operator wajib memiliki kelompok usaha; validasi kondisional dilakukan di Laravel.
            $table->foreignId('business_group_id')
                ->nullable()
                ->after('id')
                ->constrained('business_groups')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['business_group_id']);
            $table->dropColumn([
                'business_group_id',
                'role',
                'is_active',
            ]);
        });
    }
};
