<?php

namespace App\Services\PurchaseChannels;

use App\Models\Product;
use InvalidArgumentException;

final class PurchaseChannelService
{
    /** @var array<string, PurchaseChannelStrategy> */
    private array $strategies = [];

    /** @param iterable<PurchaseChannelStrategy> $strategies */
    public function __construct(iterable $strategies)
    {
        foreach ($strategies as $strategy) {
            $this->strategies[$strategy->channel()] = $strategy;
        }
    }

    public function url(string $channel, Product $product): string
    {
        $key = strtolower(trim($channel));
        $strategy = $this->strategies[$key] ?? null;

        if ($strategy === null) {
            throw new InvalidArgumentException('Kanal pembelian tidak didukung.');
        }

        $url = $strategy->buildUrl($product);

        if ($url === null) {
            throw new InvalidArgumentException(
                'Kanal pembelian belum dikonfigurasi dengan benar.'
            );
        }

        return $url;
    }
}
