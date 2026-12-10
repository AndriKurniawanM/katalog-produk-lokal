<?php

namespace App\Services\PurchaseChannels;

use App\Models\Product;

final class ShopeePurchaseStrategy implements PurchaseChannelStrategy
{
    private const ALLOWED_HOSTS = [
        'shopee.co.id',
        'www.shopee.co.id',
        'shope.ee',
        's.shopee.co.id',
        's.shopee.com',
    ];

    public function channel(): string
    {
        return 'shopee';
    }

    public function buildUrl(Product $product): ?string
    {
        $url = trim((string) $product->shopee_url);

        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        // Tolak URL dengan kredensial di authority agar tidak menyamarkan host tujuan.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if ($scheme !== 'https' || ! in_array($host, self::ALLOWED_HOSTS, true)) {
            return null;
        }

        return $url;
    }
}
