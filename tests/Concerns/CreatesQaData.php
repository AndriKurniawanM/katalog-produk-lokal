<?php

namespace Tests\Concerns;

use App\Models\BusinessGroup;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Helper data QA. Tidak mengubah kode aplikasi; hanya menyediakan pembuat data
 * (business group, kategori, user operator/super admin, produk, dan statistik)
 * untuk kebutuhan pengujian. Tidak memakai factory Product/ProductView/
 * PurchaseClick karena factory tersebut tidak tersedia di repositori.
 */
trait CreatesQaData
{
    protected function makeBusinessGroup(?string $name = null, array $attrs = []): BusinessGroup
    {
        return BusinessGroup::create(array_merge([
            'name' => $name ?? 'Kelompok QA '.Str::random(6),
        ], $attrs));
    }

    protected function makeCategory(?string $name = null, bool $active = true): Category
    {
        return Category::create([
            'name' => $name ?? 'Kategori QA '.Str::random(6),
            'is_active' => $active,
        ]);
    }

    protected function makeSuperAdmin(array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $user->forceFill([
            'role' => 'super_admin',
            'is_active' => true,
            'business_group_id' => null,
        ])->save();

        return $user->fresh();
    }

    protected function makeOperator(?BusinessGroup $group = null, array $attrs = [], bool $active = true): User
    {
        $group ??= $this->makeBusinessGroup();

        $user = User::factory()->create($attrs);
        $user->forceFill([
            'role' => 'operator',
            'is_active' => $active,
            'business_group_id' => $group->id,
        ])->save();

        return $user->fresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeProduct(
        ?User $creator = null,
        ?Category $category = null,
        ?BusinessGroup $group = null,
        array $overrides = []
    ): Product {
        $creator ??= $this->makeSuperAdmin();
        $group ??= $this->makeBusinessGroup();
        $category ??= $this->makeCategory();

        $name = $overrides['name'] ?? 'Produk QA '.Str::random(6);
        $businessGroupId = $overrides['business_group_id'] ?? $group->id;
        $createdBy = $overrides['created_by'] ?? $creator->id;

        unset($overrides['business_group_id'], $overrides['created_by'], $overrides['slug']);

        $product = new Product(array_merge([
            'category_id' => $category->id,
            'name' => $name,
            'description' => 'Deskripsi QA',
            'price' => 10000,
            'status' => Product::STATUS_ACTIVE,
        ], $overrides));

        $product->business_group_id = $businessGroupId;
        $product->created_by = $createdBy;
        $product->slug = Str::slug($name).'-'.Str::random(6);
        $product->save();

        return $product->fresh();
    }

    protected function makeView(Product $product, mixed $viewedAt = null): ProductView
    {
        return ProductView::create([
            'product_id' => $product->id,
            'viewed_at' => $viewedAt ?? now(),
        ]);
    }

    protected function makeClick(Product $product, string $channel = 'whatsapp', mixed $clickedAt = null): PurchaseClick
    {
        return PurchaseClick::create([
            'product_id' => $product->id,
            'channel' => strtolower($channel),
            'clicked_at' => $clickedAt ?? now(),
        ]);
    }
}
