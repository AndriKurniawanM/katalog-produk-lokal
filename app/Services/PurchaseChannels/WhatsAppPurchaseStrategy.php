<?php

namespace App\Services\PurchaseChannels;

use App\Models\Product;

final class WhatsAppPurchaseStrategy implements PurchaseChannelStrategy
{
    public function channel(): string
    {
        return 'whatsapp';
    }

    public function buildUrl(Product $product): ?string
    {
        $raw = trim((string) $product->whatsapp_number);

        if ($raw === '' || ! preg_match('/^\+?[0-9\s().-]+$/', $raw)) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        // Format akhir 628... dengan total 11-14 digit.
        if (! preg_match('/^628[1-9][0-9]{7,10}$/', $phone)) {
            return null;
        }

        $priceLabel = (float) $product->price === 0.0
            ? 'Gratis'
            : 'Rp' . number_format((float) $product->price, 0, ',', '.');

        $message = sprintf(
            "Halo, saya tertarik membeli:\nProduk: %s\nHarga: %s",
            $product->name,
            $priceLabel
        );

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }
}
