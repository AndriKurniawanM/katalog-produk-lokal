<?php

namespace App\Services\PurchaseChannels;

use App\Models\Product;

interface PurchaseChannelStrategy
{
    public function channel(): string;

    public function buildUrl(Product $product): ?string;
}
