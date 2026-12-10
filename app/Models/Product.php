<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class Product extends Model
{
    /**
     * Nilai kanonik kolom `status` (ENUM lower-case).
     * Label Indonesia hanya untuk tampilan UI.
     */
    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    protected static function booted(): void
    {
        static::updating(function (Product $product): void {
            if ($product->isDirty('created_by')) {
                throw new LogicException('created_by tidak boleh diubah setelah produk dibuat.');
            }

            if ($product->isDirty('slug')) {
                throw new LogicException('slug tidak boleh diubah setelah produk dibuat.');
            }
        });

        // Pastikan produk tidak dihapus secara permanen melalui aplikasi,
        // sehingga riwayat statistik (views dan clicks) tetap terjaga (BR-13, D-17).
        static::deleting(function (Product $product): void {
            throw new LogicException('Produk tidak boleh dihapus secara permanen; gunakan pengarsipan (status Arsip/archived) untuk menjaga riwayat statistik.');
        });
    }

    // business_group_id, created_by, dan slug sengaja tidak mass assignable:
    // ketiganya ditetapkan/diubah secara eksplisit oleh backend demi keamanan otorisasi.
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'whatsapp_number',
        'shopee_url',
        'status',
        'featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'featured' => 'boolean',
        ];
    }

    public function businessGroup(): BelongsTo
    {
        return $this->belongsTo(BusinessGroup::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relasi ke pembuat awal produk (created_by).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Alias relasi ke pembuat awal produk.
     */
    public function user(): BelongsTo
    {
        return $this->creator();
    }

    public function views(): HasMany
    {
        return $this->hasMany(ProductView::class);
    }

    /**
     * Alias relasi ke views produk.
     */
    public function productViews(): HasMany
    {
        return $this->views();
    }

    public function purchaseClicks(): HasMany
    {
        return $this->hasMany(PurchaseClick::class);
    }

    /**
     * URL gambar siap tampil.
     *
     * Mendukung dua bentuk nilai pada kolom `image`:
     * - path relatif disk `public` (hasil upload operator), dan
     * - URL absolut (mis. foto placeholder yang diisi seeder).
     */
    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }

        return asset('storage/' . ltrim($this->image, '/'));
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }
}
